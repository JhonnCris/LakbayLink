<?php

namespace App\Console\Commands;

use App\Domains\Administration\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Signature('lakbay:maintenance {--include-collection : Run approved sources on Sunday UTC}')]
#[Description('Run due maintenance once per UTC day from an external scheduler')]
class RunMaintenance extends Command
{
    public function handle(AuditLogger $audit): int
    {
        $cache = Cache::store('database');
        $store = $cache->getStore();
        if (! $store instanceof LockProvider) {
            $this->error('Maintenance requires an atomic lock provider.');

            return self::FAILURE;
        }
        $lock = $store->lock('maintenance:running', 1800);
        if (! $lock->get()) {
            $audit->operation('maintenance', 'overlap');
            $this->error('Another maintenance run is active.');

            return self::FAILURE;
        }

        try {
            $date = now('UTC');
            $failed = false;
            $tasks = ['check-stale', 'prune-analytics', 'snapshot-resources', 'expire-business-evidence', 'expire-complaints', 'prune-audit'];
            if ($date->isSunday() && $this->option('include-collection')) {
                $tasks[] = 'collect-sources';
            }

            foreach ($tasks as $task) {
                $key = 'maintenance:'.$date->toDateString().':'.$task;
                if ($cache->has($key)) {
                    $this->line($task.' already completed');

                    continue;
                }

                $run = function () use ($cache, $key, $task): bool {
                    $options = match ($task) {
                        'snapshot-resources' => ['--external' => true],
                        'collect-sources' => ['--resume-today' => true, '--existing-only' => true],
                        default => [],
                    };
                    // The hosted scheduler cannot read complaints or change arbitrary audit rows.
                    $restricted = config('database.connections.pgsql.username') === 'lakbay_maintenance'
                        && DB::connection()->getDriverName() === 'pgsql';
                    if ($restricted && $task === 'expire-complaints') {
                        DB::select('SELECT lakbay_scheduler.expire_complaints()');
                    } elseif ($restricted && $task === 'prune-audit') {
                        DB::select('SELECT lakbay_scheduler.prune_audit()');
                    } elseif ($this->callSilent('lakbay:'.$task, $options) !== self::SUCCESS) {
                        return false;
                    }
                    if (! $cache->put($key, true, 172800)) {
                        throw new \RuntimeException('Could not record maintenance completion.');
                    }

                    return true;
                };

                // Collection performs network I/O and commits each source independently.
                $audit->operation('maintenance', $task.'.started');
                try {
                    $ok = $task === 'collect-sources' ? $run() : DB::transaction($run);
                } catch (\Throwable $exception) {
                    $audit->operation('maintenance', $task.'.failed');
                    throw $exception;
                }
                $audit->operation('maintenance', $task.($ok ? '.completed' : '.failed'));
                $this->line($task.($ok ? ' completed' : ' failed'));
                $failed = $failed || ! $ok;
            }

            return $failed ? self::FAILURE : self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}

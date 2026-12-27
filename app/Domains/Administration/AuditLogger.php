<?php

namespace App\Domains\Administration;

use App\Services\FirebasePush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    public function operation(string $type, string $action): void
    {
        DB::table('audit_logs')->insert([
            'actor_role' => 'system',
            'entity_type' => $type,
            'action' => $type.'.'.$action,
            'created_at' => now(),
        ]);
        if ($action === 'failed') {
            FirebasePush::staff();
        }
    }

    /**
     * Write an immutable record to `audit_logs`.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $changes = null,
        ?Request $request = null,
        ?int $actorId = null,
        ?string $actorRole = null
    ): void {
        $req = $request ?? (app()->runningInConsole() ? null : request());
        $uid = $actorId ?? $req?->user()?->id;

        DB::table('audit_logs')->insert(array_filter([
            'actor_id' => $uid,
            'actor_role' => $actorRole ?? $req?->attributes->get('admin_role') ?? 'admin',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'changes' => $changes !== null ? json_encode($changes) : null,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? substr((string) $req->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ], static fn ($value): bool => $value !== null));
    }
}

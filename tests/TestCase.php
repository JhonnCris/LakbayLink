<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        // RefreshDatabase runs during trait setup, before individual setUp methods.
        $driver = $app['config']->get('database.default');
        $config = $app['config']->get("database.connections.{$driver}", []);
        $database = $config['database'] ?? null;
        $isolated = match ($driver) {
            'sqlite' => $database === ':memory:',
            'pgsql' => $database === 'lakbaylink_test' && in_array($config['host'] ?? null, ['127.0.0.1', 'localhost', '::1'], true),
            default => false,
        };
        if (! $app->environment('testing') || $app->configurationIsCached() || ! $isolated
            || ($config['driver'] ?? null) !== $driver || ! empty($config['url']) || isset($config['write'])) {
            throw new RuntimeException('Unsafe test configuration. Use uncached testing settings with in-memory SQLite or local lakbaylink_test and no DB_URL.');
        }
        if ($driver === 'pgsql' && $app['db']->connection()->selectOne('select current_database() as name')->name !== $database) {
            throw new RuntimeException('The PostgreSQL connection did not reach lakbaylink_test.');
        }

        return $app;
    }
}

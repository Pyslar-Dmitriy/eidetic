<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * docker-compose injects .env into the container's process environment via env_file,
     * which prevents Dotenv's safeLoad() from overriding those values with .env.testing.
     * Re-apply DB settings from .env.testing explicitly, before RefreshDatabase runs.
     */
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $envFile = base_path('.env.testing');

        if (! file_exists($envFile)) {
            return;
        }

        $vars = parse_ini_file($envFile, false, INI_SCANNER_RAW);

        $overrides = array_filter([
            'database.connections.pgsql.database' => $vars['DB_DATABASE'] ?? null,
            'database.connections.pgsql.host'     => $vars['DB_HOST'] ?? null,
            'database.connections.pgsql.port'     => $vars['DB_PORT'] ?? null,
            'database.connections.pgsql.username' => $vars['DB_USERNAME'] ?? null,
            'database.connections.pgsql.password' => $vars['DB_PASSWORD'] ?? null,
        ]);

        if (! empty($overrides)) {
            config($overrides);
            DB::purge('pgsql');
        }
    }
}

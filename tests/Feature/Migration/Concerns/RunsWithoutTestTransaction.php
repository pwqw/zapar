<?php

namespace Tests\Feature\Migration\Concerns;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Once;
use Spatie\Permission\PermissionRegistrar;

/**
 * Legacy migration fixtures create schema inside the test, which implicitly commits DDL on
 * MySQL/MariaDB and PostgreSQL and destroys the surrounding test transaction. Tests using this
 * trait run without an ambient transaction and start and end each test against a clean schema.
 */
trait RunsWithoutTestTransaction
{
    protected array $connectionsToTransact = [];

    public function setUp(): void
    {
        parent::setUp();

        $this->refreshDatabaseForLegacyMigrations();
    }

    protected function tearDown(): void
    {
        $this->refreshDatabaseForLegacyMigrations();

        parent::tearDown();
    }

    private function refreshDatabaseForLegacyMigrations(): void
    {
        Once::flush();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Artisan::call('migrate:fresh', ['--force' => true]);
    }
}

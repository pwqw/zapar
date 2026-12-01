<?php

namespace Tests\Unit\Services\Backup\Drivers;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\Drivers\SqliteBackupDriver;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SqliteBackupDriverTest extends TestCase
{
    #[Test]
    public function supportsOnlySqlite(): void
    {
        $driver = new SqliteBackupDriver();

        self::assertTrue($driver->supports('sqlite'));
        self::assertFalse($driver->supports('mysql'));
        self::assertFalse($driver->supports('pgsql'));
    }

    #[Test]
    public function buildsTheSqliteDumpCommand(): void
    {
        $driver = new SqliteBackupDriver();

        self::assertSame(
            ['sqlite3', '/var/lib/koel/database.sqlite', '.dump'],
            $driver->command(['driver' => 'sqlite', 'database' => '/var/lib/koel/database.sqlite']),
        );
        self::assertSame([], $driver->environment(['driver' => 'sqlite']));
    }

    #[Test]
    public function rejectsAConnectionWithoutDatabasePath(): void
    {
        $this->expectException(DatabaseBackupFailedException::class);

        (new SqliteBackupDriver())->command(['driver' => 'sqlite']);
    }
}

<?php

namespace Tests\Unit\Services\Backup\Drivers;

use App\Services\Backup\Drivers\PostgresBackupDriver;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PostgresBackupDriverTest extends TestCase
{
    private array $connection = [
        'driver' => 'pgsql',
        'host' => 'db.internal',
        'port' => 5433,
        'database' => 'koel',
        'username' => 'koel',
        'password' => 'super-secret',
    ];

    #[Test]
    public function supportsOnlyPostgres(): void
    {
        $driver = new PostgresBackupDriver();

        self::assertTrue($driver->supports('pgsql'));
        self::assertFalse($driver->supports('mysql'));
        self::assertFalse($driver->supports('sqlite'));
    }

    #[Test]
    public function buildsThePgDumpCommand(): void
    {
        $command = (new PostgresBackupDriver())->command($this->connection);

        self::assertSame('pg_dump', $command[0]);
        self::assertContains('--no-password', $command);
        self::assertContains('--host=db.internal', $command);
        self::assertContains('--port=5433', $command);
        self::assertContains('--username=koel', $command);
        self::assertSame('koel', $command[array_key_last($command)]);
    }

    #[Test]
    public function passesThePasswordThroughTheEnvironmentAndNeverThroughArgv(): void
    {
        $driver = new PostgresBackupDriver();

        self::assertSame(['PGPASSWORD' => 'super-secret'], $driver->environment($this->connection));
        self::assertNotContains('super-secret', $driver->command($this->connection));
    }
}

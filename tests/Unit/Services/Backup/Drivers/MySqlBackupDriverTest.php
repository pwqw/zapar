<?php

namespace Tests\Unit\Services\Backup\Drivers;

use App\Services\Backup\Drivers\MySqlBackupDriver;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MySqlBackupDriverTest extends TestCase
{
    private array $connection = [
        'driver' => 'mysql',
        'host' => 'db.internal',
        'port' => 3307,
        'database' => 'koel',
        'username' => 'koel',
        'password' => 'super-secret',
        'unix_socket' => '',
    ];

    #[Test]
    public function supportsMysqlAndMariadb(): void
    {
        $driver = new MySqlBackupDriver();

        self::assertTrue($driver->supports('mysql'));
        self::assertTrue($driver->supports('mariadb'));
        self::assertFalse($driver->supports('pgsql'));
        self::assertFalse($driver->supports('sqlite'));
    }

    #[Test]
    public function buildsTheMysqldumpCommand(): void
    {
        $command = (new MySqlBackupDriver())->command($this->connection);

        self::assertSame('mysqldump', $command[0]);
        self::assertContains('--single-transaction', $command);
        self::assertContains('--quick', $command);
        self::assertContains('--routines', $command);
        self::assertContains('--triggers', $command);
        self::assertContains('--no-tablespaces', $command);
        self::assertContains('--host=db.internal', $command);
        self::assertContains('--port=3307', $command);
        self::assertContains('--user=koel', $command);
        self::assertSame('koel', $command[array_key_last($command)]);
    }

    #[Test]
    public function usesTheUnixSocketWhenConfigured(): void
    {
        $command = (new MySqlBackupDriver())->command([
            ...$this->connection,
            'unix_socket' => '/var/run/mysqld/mysqld.sock',
        ]);

        self::assertContains('--socket=/var/run/mysqld/mysqld.sock', $command);
    }

    #[Test]
    public function passesThePasswordThroughTheEnvironmentAndNeverThroughArgv(): void
    {
        $driver = new MySqlBackupDriver();

        self::assertSame(['MYSQL_PWD' => 'super-secret'], $driver->environment($this->connection));
        self::assertNotContains('super-secret', $driver->command($this->connection));
    }
}

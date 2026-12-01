<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\TestDatabaseGuard;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    #[Test]
    #[DataProvider('disposableConnections')]
    public function acceptsADisposableDatabase(string $connection, string $database): void
    {
        $this->expectNotToPerformAssertions();

        TestDatabaseGuard::assertAllows($connection, $database);
    }

    #[Test]
    #[DataProvider('realConnections')]
    public function rejectsARealDatabase(string $connection, string $database): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('against "%s" ("%s")', $connection, $database));

        TestDatabaseGuard::assertAllows($connection, $database);
    }

    /** @return array<string, array{string, string}> */
    public static function disposableConnections(): array
    {
        return [
            'in-memory sqlite' => ['sqlite', ':memory:'],
            'ci mysql' => ['mysql-ci', 'koel'],
            'ci pgsql' => ['pgsql-ci', 'koel'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function realConnections(): array
    {
        return [
            'mysql' => ['mysql', 'koel'],
            'mariadb' => ['mariadb', 'koel'],
            'pgsql' => ['pgsql', 'koel'],
            'sqlsrv' => ['sqlsrv', 'koel'],
            'sqlite file' => ['sqlite', '/var/www/database/database.sqlite'],
            'persistent sqlite' => ['sqlite-persistent', '/var/www/database/koel.sqlite'],
            'e2e sqlite' => ['sqlite-e2e', '/var/www/database/e2e.sqlite'],
        ];
    }
}

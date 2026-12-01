<?php

namespace Tests\Support;

use RuntimeException;

/**
 * Refuses to let the test suite run against a database that is not disposable.
 *
 * @see \Tests\TestCase::setUp()
 */
final class TestDatabaseGuard
{
    /**
     * Connections that exist only for the cross-database workflows, where they point at the
     * throwaway services those workflows provision. The development and production connections
     * (`mysql`, `mariadb`, `pgsql`, `sqlsrv`) are deliberately absent: they stay rejected always.
     *
     * @var list<string>
     */
    private const CI_CONNECTIONS = ['mysql-ci', 'pgsql-ci'];

    public static function assertAllows(string $connection, mixed $database): void
    {
        $isDisposable = $connection === 'sqlite'
            ? $database === ':memory:'
            : in_array($connection, self::CI_CONNECTIONS, true);

        throw_unless(
            $isDisposable,
            RuntimeException::class,
            sprintf(
                'Refusing to run tests against "%s" ("%s"): it is not a disposable test database, so the suite would destroy real data. '
                . 'Run locally with `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test`, '
                . 'or use the mysql-ci/pgsql-ci connections the cross-database workflows export.',
                $connection,
                is_string($database) && $database !== '' ? $database : 'no database',
            ),
        );
    }
}

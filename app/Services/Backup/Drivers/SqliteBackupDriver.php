<?php

namespace App\Services\Backup\Drivers;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\Contracts\BackupDriver;

final class SqliteBackupDriver implements BackupDriver
{
    public function supports(string $driver): bool
    {
        return $driver === 'sqlite';
    }

    public function command(array $config): array
    {
        $database = (string) ($config['database'] ?? '');

        throw_if(
            $database === '',
            DatabaseBackupFailedException::class,
            'The SQLite connection has no database path configured.',
        );

        return ['sqlite3', $database, '.dump'];
    }

    public function environment(array $config): array
    {
        return [];
    }
}

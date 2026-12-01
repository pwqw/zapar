<?php

namespace App\Services\Backup\Drivers;

use App\Services\Backup\Contracts\BackupDriver;

final class PostgresBackupDriver implements BackupDriver
{
    public function supports(string $driver): bool
    {
        return $driver === 'pgsql';
    }

    public function command(array $config): array
    {
        return [
            'pg_dump',
            '--no-password',
            '--host=' . (string) ($config['host'] ?? '127.0.0.1'),
            '--port=' . (string) ($config['port'] ?? '5432'),
            '--username=' . (string) ($config['username'] ?? ''),
            (string) ($config['database'] ?? ''),
        ];
    }

    public function environment(array $config): array
    {
        return ['PGPASSWORD' => (string) ($config['password'] ?? '')];
    }
}

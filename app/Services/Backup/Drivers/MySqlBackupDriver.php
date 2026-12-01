<?php

namespace App\Services\Backup\Drivers;

use App\Services\Backup\Contracts\BackupDriver;

final class MySqlBackupDriver implements BackupDriver
{
    private const array SUPPORTED_DRIVERS = ['mysql', 'mariadb'];

    public function supports(string $driver): bool
    {
        return in_array($driver, self::SUPPORTED_DRIVERS, true);
    }

    public function command(array $config): array
    {
        $command = [
            'mysqldump',
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--no-tablespaces',
            '--host=' . (string) ($config['host'] ?? '127.0.0.1'),
            '--port=' . (string) ($config['port'] ?? '3306'),
            '--user=' . (string) ($config['username'] ?? ''),
        ];

        if (isset($config['unix_socket']) && $config['unix_socket'] !== '') {
            $command[] = '--socket=' . (string) $config['unix_socket'];
        }

        $command[] = (string) ($config['database'] ?? '');

        return $command;
    }

    public function environment(array $config): array
    {
        return ['MYSQL_PWD' => (string) ($config['password'] ?? '')];
    }
}

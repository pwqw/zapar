<?php

namespace App\Services\Backup;

use App\Exceptions\DatabaseBackupFailedException;
use App\Services\Backup\Contracts\BackupDriver;
use App\Services\Backup\Contracts\BackupDumper;
use App\Services\Backup\Contracts\BackupVerifier;
use App\Services\Backup\Drivers\MySqlBackupDriver;
use App\Services\Backup\Drivers\PostgresBackupDriver;
use App\Services\Backup\Drivers\SqliteBackupDriver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class DatabaseBackupService
{
    /**
     * @param array<string, array<string, mixed>> $connections
     */
    public function __construct(
        private readonly BackupDumper $dumper,
        private readonly BackupVerifier $verifier,
        private readonly MySqlBackupDriver $mySqlDriver,
        private readonly PostgresBackupDriver $postgresDriver,
        private readonly SqliteBackupDriver $sqliteDriver,
        #[Config('database.default')]
        private readonly string $defaultConnection,
        #[Config('database.connections')]
        private readonly array $connections,
    ) {}

    public function create(string $directory, int $minimumBytes): string
    {
        $connection = $this->resolveConnection();
        $driver = $this->resolveDriver($connection);

        $absoluteDirectory = $this->resolveDirectory($directory);
        File::ensureDirectoryExists($absoluteDirectory);

        $destination = sprintf(
            '%s%szapar-%s.sql.gz',
            $absoluteDirectory,
            DIRECTORY_SEPARATOR,
            now()->format('Ymd-His'),
        );

        $temporaryPath = tempnam($absoluteDirectory, '.zapar-backup-');

        if ($temporaryPath === false) {
            throw new DatabaseBackupFailedException(sprintf(
                'A temporary file could not be created in "%s".',
                $absoluteDirectory,
            ));
        }

        try {
            $this->dumper->dump($driver->command($connection), $driver->environment($connection), $temporaryPath);

            $this->verifier->assertValid($temporaryPath, $minimumBytes);

            throw_unless(
                File::move($temporaryPath, $destination),
                DatabaseBackupFailedException::class,
                sprintf('The verified backup could not be moved to "%s".', $destination),
            );
        } catch (Throwable $exception) {
            File::delete($temporaryPath);

            if ($exception instanceof DatabaseBackupFailedException) {
                throw $exception;
            }

            throw new DatabaseBackupFailedException($exception->getMessage(), previous: $exception);
        }

        return $destination;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveConnection(): array
    {
        $connection = $this->connections[$this->defaultConnection] ?? null;

        if (!is_array($connection)) {
            throw new DatabaseBackupFailedException(sprintf(
                'The default database connection "%s" is not configured.',
                $this->defaultConnection,
            ));
        }

        return $connection;
    }

    /**
     * @param array<string, mixed> $connection
     */
    private function resolveDriver(array $connection): BackupDriver
    {
        $driverName = (string) ($connection['driver'] ?? $this->defaultConnection);

        foreach ($this->drivers() as $driver) {
            if ($driver->supports($driverName)) {
                return $driver;
            }
        }

        throw new DatabaseBackupFailedException(sprintf(
            'No backup driver supports the "%s" database driver.',
            $driverName,
        ));
    }

    /**
     * @return array<BackupDriver>
     */
    private function drivers(): array
    {
        return [$this->mySqlDriver, $this->postgresDriver, $this->sqliteDriver];
    }

    private function resolveDirectory(string $directory): string
    {
        $trimmed = rtrim($directory, DIRECTORY_SEPARATOR);

        if (Str::startsWith($trimmed, ['/', '\\']) || preg_match('/^[A-Za-z]:[\\\\\/]/', $trimmed) === 1) {
            return $trimmed;
        }

        return base_path($trimmed);
    }
}

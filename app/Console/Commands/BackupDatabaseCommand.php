<?php

namespace App\Console\Commands;

use App\Services\Backup\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'zapar:backup-database
        {--directory=storage/app/backups : Directory that receives the compressed dump}
        {--minimum-bytes=1024 : Minimum accepted size of the compressed dump}';

    protected $description = 'Create and verify a compressed backup of the default database connection';

    public function handle(DatabaseBackupService $service): int
    {
        $minimumBytes = filter_var($this->option('minimum-bytes'), FILTER_VALIDATE_INT);

        if ($minimumBytes === false || $minimumBytes < 0) {
            $this->components->error('The --minimum-bytes option must be a non-negative integer.');

            return self::FAILURE;
        }

        try {
            $path = $service->create((string) $this->option('directory'), $minimumBytes);
        } catch (Throwable $exception) {
            $this->components->error(sprintf('Database backup failed: %s', $exception->getMessage()));

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Database backup written to %s (%s bytes).',
            $path,
            number_format(File::size($path)),
        ));

        return self::SUCCESS;
    }
}

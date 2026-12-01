<?php

namespace App\Console\Commands;

use App\Services\Image\LegacyArtworkMigrator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class UpgradeLegacyArtworkCommand extends Command
{
    protected $signature = 'zapar:upgrade-legacy-artwork
        {--no-backup : Skip the compressed backup of the legacy directory}';

    protected $description = 'Copy the v9.2 legacy artwork onto the images disk without removing the originals';

    public function handle(LegacyArtworkMigrator $migrator): int
    {
        if (!LegacyArtworkMigrator::hasLegacyDirectory()) {
            $this->components->info('No legacy artwork to migrate.');

            return self::SUCCESS;
        }

        try {
            $pending = $migrator->pendingKeys();
        } catch (Throwable $e) {
            $this->components->error(sprintf('Could not initialize the images disk: %s', $e->getMessage()));
            $this->components->warn(
                'Ensure storage/app/public exists and public/storage resolves: '
                . 'mkdir -p storage/app/public/images && php artisan storage:link --relative --force',
            );

            return self::FAILURE;
        }

        if ($pending === []) {
            $this->components->info('No legacy artwork is pending: every original is already on the images disk.');

            return self::SUCCESS;
        }

        $driver = (string) config('filesystems.disks.images.driver');

        if ($driver !== 'local') {
            $this->components->error(sprintf(
                'The images disk uses the "%1$s" driver; cannot transport %2$d legacy image(s) with the %1$s driver; move them to the bucket manually.',
                $driver,
                count($pending),
            ));

            return self::FAILURE;
        }

        $diskRoot = (string) config('filesystems.disks.images.root');
        $legacyDirectory = LegacyArtworkMigrator::legacyDirectory();

        if (self::isInside($legacyDirectory, $diskRoot)) {
            $this->components->error(sprintf(
                'The images disk root (%s) is inside the legacy directory (%s); the source and destination would collide and artwork could be lost.',
                $diskRoot,
                $legacyDirectory,
            ));

            return self::FAILURE;
        }

        if (!$this->option('no-backup')) {
            $backup = $this->createBackup();

            if ($backup === null) {
                return self::FAILURE;
            }

            $this->components->info(sprintf('Legacy artwork backup written to %s.', $backup));
        }

        $counts = $migrator->copy();

        $this->components->info(sprintf(
            'Artwork: %d copied, %d skipped, %d failed. %d original(s) kept in public/%s; they are not deleted, remove them by hand once the deploy is verified.',
            $counts['copied'],
            $counts['skipped'],
            $counts['failed'],
            $migrator->pendingCount(),
            LegacyArtworkMigrator::LEGACY_DIR,
        ));

        return $counts['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function createBackup(): ?string
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $baseName = 'legacy-artwork-' . now()->format('Y-m-d_His');
        $destination = self::availableBackupPath($directory, $baseName);
        $temporary = $destination . '.tmp';

        try {
            $archive = Process::timeout(900)->run([
                'tar',
                'czf',
                $temporary,
                '-C',
                public_path(),
                LegacyArtworkMigrator::LEGACY_DIR,
            ]);

            throw_unless($archive->successful(), RuntimeException::class, trim($archive->errorOutput()));

            $listing = Process::timeout(900)->run(['tar', 'tzf', $temporary]);

            if (!$listing->successful() || !File::exists($temporary) || File::size($temporary) === 0) {
                File::delete($temporary);
                $this->components->error('Legacy artwork backup is empty or unreadable.');

                return null;
            }

            File::move($temporary, $destination);

            return $destination;
        } catch (Throwable $e) {
            File::delete($temporary);
            $this->components->error(sprintf('Legacy artwork backup failed: %s', $e->getMessage()));

            return null;
        }
    }

    private static function availableBackupPath(string $directory, string $baseName): string
    {
        $existing = count(File::glob(sprintf('%s/%s*.tgz', $directory, $baseName)));
        $suffix = $existing === 0 ? '' : '-' . $existing;

        return sprintf('%s/%s%s.tgz', $directory, $baseName, $suffix);
    }

    private static function isInside(string $directory, string $candidate): bool
    {
        $directory = self::normalizePath($directory);
        $candidate = self::normalizePath($candidate);

        return str_starts_with($candidate . DIRECTORY_SEPARATOR, $directory . DIRECTORY_SEPARATOR);
    }

    private static function normalizePath(string $path): string
    {
        $resolved = realpath($path);
        $normalized = rtrim(str_replace('\\', '/', $resolved ?: $path), '/');

        return $normalized === '' ? '/' : $normalized;
    }
}

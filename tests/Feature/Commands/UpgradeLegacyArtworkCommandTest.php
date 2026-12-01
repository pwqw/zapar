<?php

namespace Tests\Feature\Commands;

use App\Services\Image\ImageStorage;
use App\Services\Image\LegacyArtworkMigrator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToCreateDirectory;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UpgradeLegacyArtworkCommandTest extends TestCase
{
    private array $existingBackups = [];

    public function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(public_path(LegacyArtworkMigrator::LEGACY_DIR));
        $this->existingBackups = File::glob(storage_path('app/backups/legacy-artwork-*.tgz'));
    }

    public function tearDown(): void
    {
        File::deleteDirectory(public_path(LegacyArtworkMigrator::LEGACY_DIR));

        $newBackups = array_diff(File::glob(storage_path('app/backups/legacy-artwork-*.tgz')), $this->existingBackups);

        foreach ($newBackups as $backup) {
            File::delete($backup);
        }

        parent::tearDown();
    }

    #[Test]
    public function reportsNothingWithoutALegacyDirectory(): void
    {
        Storage::fake(ImageStorage::DISK);

        $this
            ->artisan('zapar:upgrade-legacy-artwork')
            ->expectsOutputToContain('No legacy artwork to migrate.')
            ->assertSuccessful();
    }

    #[Test]
    public function reportsNothingWhenEveryOriginalIsAlreadyOnTheDisk(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp');
        $disk->put('cover.webp', 'current-bytes');

        $this
            ->artisan('zapar:upgrade-legacy-artwork')
            ->expectsOutputToContain('No legacy artwork is pending')
            ->assertSuccessful();
    }

    #[Test]
    public function copiesTheLegacyArtworkAndKeepsTheOriginals(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('nested/cover.webp', 'legacy-bytes');

        $this
            ->artisan('zapar:upgrade-legacy-artwork', ['--no-backup' => true])
            ->expectsOutputToContain('1 copied, 0 skipped, 0 failed')
            ->assertSuccessful();

        self::assertSame('legacy-bytes', $disk->get('nested/cover.webp'));
        self::assertFileExists(public_path(LegacyArtworkMigrator::LEGACY_DIR . '/nested/cover.webp'));
    }

    #[Test]
    public function skipsTheBackupWhenAskedAndStillCopies(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp', 'legacy-bytes');

        $this->artisan('zapar:upgrade-legacy-artwork', ['--no-backup' => true])->assertSuccessful();

        self::assertSame($this->existingBackups, File::glob(storage_path('app/backups/legacy-artwork-*.tgz')));
        self::assertSame('legacy-bytes', $disk->get('cover.webp'));
    }

    #[Test]
    public function writesAReadableBackupArchive(): void
    {
        if (!Process::run(['tar', '--version'])->successful()) {
            self::markTestSkipped('tar is not available.');
        }

        Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp');

        $this
            ->artisan('zapar:upgrade-legacy-artwork')
            ->expectsOutputToContain('Legacy artwork backup written to')
            ->assertSuccessful();

        $newBackups = array_values(array_diff(
            File::glob(storage_path('app/backups/legacy-artwork-*.tgz')),
            $this->existingBackups,
        ));

        self::assertCount(1, $newBackups);
        self::assertGreaterThan(0, File::size($newBackups[0]));

        $listing = Process::run(['tar', 'tzf', $newBackups[0]]);

        self::assertTrue($listing->successful());
        self::assertStringContainsString('img/storage/cover.webp', $listing->output());
    }

    #[Test]
    public function succeedsWithANonLocalDriverWhenNothingIsPending(): void
    {
        config(['filesystems.disks.images.driver' => 's3']);

        $this
            ->artisan('zapar:upgrade-legacy-artwork')
            ->expectsOutputToContain('No legacy artwork to migrate.')
            ->assertSuccessful();
    }

    #[Test]
    public function failsWithANonLocalDriverWhenArtworkIsPending(): void
    {
        Storage::fake(ImageStorage::DISK);
        config(['filesystems.disks.images.driver' => 's3']);
        self::createLegacyImage('cover.webp');

        $this
            ->artisan('zapar:upgrade-legacy-artwork')
            ->expectsOutputToContain('move them to the bucket manually')
            ->assertFailed();
    }

    #[Test]
    public function failsWhenTheDiskRootIsInsideTheLegacyDirectory(): void
    {
        config([
            'filesystems.disks.images.driver' => 'local',
            'filesystems.disks.images.root' => public_path(LegacyArtworkMigrator::LEGACY_DIR),
        ]);
        self::createLegacyImage('cover.webp');

        $this->mock(LegacyArtworkMigrator::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('pendingKeys')->once()->andReturn(['cover.webp']);
        });

        $this
            ->artisan('zapar:upgrade-legacy-artwork', ['--no-backup' => true])
            ->expectsOutputToContain('source and destination would collide')
            ->assertFailed();

        self::assertFileExists(public_path(LegacyArtworkMigrator::LEGACY_DIR . '/cover.webp'));
    }

    #[Test]
    public function failsWithAnActionableMessageWhenTheImagesDiskCannotBeInitialized(): void
    {
        self::createLegacyImage('cover.webp');

        $this->mock(LegacyArtworkMigrator::class, static function (MockInterface $mock): void {
            $mock
                ->shouldReceive('pendingKeys')
                ->once()
                ->andThrow(UnableToCreateDirectory::atLocation(
                    public_path('storage/images'),
                    'mkdir(): No such file or directory',
                ));
        });

        $this
            ->artisan('zapar:upgrade-legacy-artwork')
            ->expectsOutputToContain('mkdir(): No such file or directory')
            ->expectsOutputToContain('storage/app/public')
            ->assertFailed();
    }

    #[Test]
    public function failsWhenTheCopyReportsFailures(): void
    {
        Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp');

        $this->mock(LegacyArtworkMigrator::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('pendingKeys')->once()->andReturn(['cover.webp']);
            $mock->shouldReceive('copy')->once()->andReturn(['copied' => 0, 'skipped' => 0, 'failed' => 1]);
            $mock->shouldReceive('pendingCount')->andReturn(1);
        });

        $this->artisan('zapar:upgrade-legacy-artwork', ['--no-backup' => true])->assertFailed();
    }

    private static function createLegacyImage(string $fileName, string $contents = 'legacy-bytes'): void
    {
        $path = public_path(LegacyArtworkMigrator::LEGACY_DIR . '/' . $fileName);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
    }
}

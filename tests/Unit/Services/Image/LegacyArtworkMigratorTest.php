<?php

namespace Tests\Unit\Services\Image;

use App\Services\Image\ImageStorage;
use App\Services\Image\LegacyArtworkMigrator;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LegacyArtworkMigratorTest extends TestCase
{
    private LegacyArtworkMigrator $migrator;

    public function setUp(): void
    {
        parent::setUp();

        $this->migrator = app(LegacyArtworkMigrator::class);
        File::deleteDirectory(public_path(LegacyArtworkMigrator::LEGACY_DIR));
    }

    public function tearDown(): void
    {
        File::deleteDirectory(public_path(LegacyArtworkMigrator::LEGACY_DIR));

        parent::tearDown();
    }

    private static function createLegacyImage(string $fileName, string $contents = 'legacy-bytes'): void
    {
        $path = public_path(LegacyArtworkMigrator::LEGACY_DIR . '/' . $fileName);
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);
    }

    #[Test]
    public function moveLegacyImagesOntoTheConfiguredDisk(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp');

        self::assertTrue($this->migrator->migrate());

        $disk->assertExists('cover.webp');
        self::assertSame('legacy-bytes', $disk->get('cover.webp'));
        self::assertDirectoryDoesNotExist(public_path(LegacyArtworkMigrator::LEGACY_DIR));
    }

    #[Test]
    public function moveImagesNestedInSubdirectoriesToo(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('nested/deeper/cover.webp', 'nested-bytes');

        self::assertSame(1, $this->migrator->pendingCount());
        self::assertTrue($this->migrator->migrate());

        self::assertSame('nested-bytes', $disk->get('nested/deeper/cover.webp'));
        self::assertDirectoryDoesNotExist(public_path(LegacyArtworkMigrator::LEGACY_DIR));
    }

    #[Test]
    public function keepWhatTheDiskAlreadyHas(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        $disk->put('cover.webp', 'current-bytes');
        self::createLegacyImage('cover.webp');

        self::assertTrue($this->migrator->migrate());

        self::assertSame('current-bytes', $disk->get('cover.webp'));
        self::assertDirectoryDoesNotExist(public_path(LegacyArtworkMigrator::LEGACY_DIR));
    }

    #[Test]
    public function keepTheLegacyFilesWhenTheDiskRefusesThem(): void
    {
        Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp');

        $this->mock(ImageStorage::class);
        Storage::shouldReceive('disk')
            ->with(ImageStorage::DISK)
            ->andReturn(Mockery::mock(Filesystem::class, static function (MockInterface $disk): void {
                $disk->allows('exists')->andReturnFalse();
                $disk->allows('put')->andReturnFalse();
            }));

        self::assertFalse($this->migrator->migrate());

        self::assertFileExists(public_path(LegacyArtworkMigrator::LEGACY_DIR . '/cover.webp'));
    }

    #[Test]
    public function copyLegacyImagesOntoTheConfiguredDiskAndKeepTheOriginals(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('nested/deeper/cover.webp', 'nested-bytes');

        self::assertSame(['copied' => 1, 'skipped' => 0, 'failed' => 0], $this->migrator->copy());

        self::assertSame('nested-bytes', $disk->get('nested/deeper/cover.webp'));
        self::assertFileExists(public_path(LegacyArtworkMigrator::LEGACY_DIR . '/nested/deeper/cover.webp'));
        self::assertDirectoryExists(public_path(LegacyArtworkMigrator::LEGACY_DIR));
    }

    #[Test]
    public function copySkipsWhatTheDiskAlreadyHas(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        $disk->put('cover.webp', 'current-bytes');
        self::createLegacyImage('cover.webp', 'legacy-bytes');

        self::assertSame(['copied' => 0, 'skipped' => 1, 'failed' => 0], $this->migrator->copy());

        self::assertSame('current-bytes', $disk->get('cover.webp'));
        self::assertFileExists(public_path(LegacyArtworkMigrator::LEGACY_DIR . '/cover.webp'));
    }

    #[Test]
    public function copyCountsWhatTheDiskRefuses(): void
    {
        Storage::fake(ImageStorage::DISK);
        self::createLegacyImage('cover.webp');

        Storage::shouldReceive('disk')
            ->with(ImageStorage::DISK)
            ->andReturn(Mockery::mock(Filesystem::class, static function (MockInterface $disk): void {
                $disk->allows('exists')->andReturnFalse();
                $disk->allows('put')->andReturnFalse();
            }));

        self::assertSame(['copied' => 0, 'skipped' => 0, 'failed' => 1], $this->migrator->copy());

        self::assertFileExists(public_path(LegacyArtworkMigrator::LEGACY_DIR . '/cover.webp'));
    }

    #[Test]
    public function copyReportsNothingWithoutALegacyDirectory(): void
    {
        Storage::fake(ImageStorage::DISK);

        self::assertSame(['copied' => 0, 'skipped' => 0, 'failed' => 0], $this->migrator->copy());
    }

    #[Test]
    public function countWhatIsWaiting(): void
    {
        self::assertSame(0, $this->migrator->pendingCount());
        self::assertFalse(LegacyArtworkMigrator::hasLegacyDirectory());

        self::createLegacyImage('one.webp');
        self::createLegacyImage('two.webp');

        self::assertSame(2, $this->migrator->pendingCount());
        self::assertTrue(LegacyArtworkMigrator::hasLegacyDirectory());
    }

    #[Test]
    public function listOnlyTheKeysTheDiskStillLacks(): void
    {
        $disk = Storage::fake(ImageStorage::DISK);
        $disk->put('cover.webp', 'current-bytes');
        self::createLegacyImage('cover.webp', 'legacy-bytes');
        self::createLegacyImage('nested/extra.webp', 'extra-bytes');
        self::createLegacyImage('.dotfile.webp', 'dot-bytes');

        $keys = $this->migrator->pendingKeys();

        sort($keys);
        self::assertSame(['.dotfile.webp', 'nested/extra.webp'], $keys);
    }

    #[Test]
    public function listNoPendingKeysWithoutALegacyDirectory(): void
    {
        Storage::fake(ImageStorage::DISK);

        self::assertSame([], $this->migrator->pendingKeys());
    }
}

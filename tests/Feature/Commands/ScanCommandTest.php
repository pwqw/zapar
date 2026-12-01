<?php

namespace Tests\Feature\Commands;

use App\Models\Setting;
use App\Models\Song;
use App\Services\Scanners\DirectoryScanner;
use App\Values\Scanning\ScanConfiguration;
use App\Values\Scanning\ScanSummary;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;

class ScanCommandTest extends TestCase
{
    #[Test]
    public function storesCanonicalMediaPathWhenAskedForOne(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', '');
        create_admin();

        $scanner = Mockery::mock(DirectoryScanner::class);
        $scanner->allows('on');
        $scanner->expects('scan')->andReturn(ScanSummary::make('scan-id', 0, 0, 0));
        $this->instance(DirectoryScanner::class, $scanner);

        $this
            ->artisan('koel:scan')
            ->expectsQuestion('Absolute path to your media directory', $this->mediaPath . '//')
            ->assertSuccessful();

        self::assertSame(realpath($this->mediaPath), Setting::get('media_path'));
    }

    #[Test]
    public function scanWithoutFlagsCreatesNewSongsAsPrivate(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);
        create_admin();

        $this->artisan('koel:scan')->assertSuccessful();

        self::assertGreaterThan(0, Song::query()->count());
        $this->assertDatabaseHas(Song::class, ['is_public' => false]);
        $this->assertDatabaseMissing(Song::class, ['is_public' => true]);
    }

    #[Test]
    public function scanWithPublicCreatesNewSongsAsPublic(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);
        create_admin();

        $this->artisan('koel:scan', ['--public' => true])->assertSuccessful();

        self::assertGreaterThan(0, Song::query()->count());
        $this->assertDatabaseHas(Song::class, ['is_public' => true]);
        $this->assertDatabaseMissing(Song::class, ['is_public' => false]);
    }

    #[Test]
    public function scanWithPrivateFlagKeepsNewSongsPrivate(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);
        create_admin();

        $this->artisan('koel:scan', ['--private' => true])->assertSuccessful();

        self::assertGreaterThan(0, Song::query()->count());
        $this->assertDatabaseHas(Song::class, ['is_public' => false]);
        $this->assertDatabaseMissing(Song::class, ['is_public' => true]);
    }

    #[Test]
    public function rescanningAnExistingPublicSongDoesNotMakeItPrivate(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);
        create_admin();

        $this->artisan('koel:scan')->assertSuccessful();
        Song::query()->update(['is_public' => true]);

        $this->artisan('koel:scan', ['--force' => true])->assertSuccessful();

        self::assertGreaterThan(0, Song::query()->count());
        $this->assertDatabaseMissing(Song::class, ['is_public' => false]);
    }

    #[Test]
    public function ignoreCommaSeparatedTags(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);
        create_admin();

        $scanner = Mockery::mock(DirectoryScanner::class);
        $scanner->allows('on');
        $scanner
            ->expects('scan')
            ->with(
                Mockery::any(),
                Mockery::on(
                    static fn (ScanConfiguration $config) => (
                        $config->ignores === [
                            'album',
                            'genre',
                            'title',
                        ]
                    ),
                ),
                Mockery::any(),
            )
            ->andReturn(ScanSummary::make('scan-id', 0, 0, 0));
        $this->instance(DirectoryScanner::class, $scanner);

        $this->artisan('koel:scan', ['--ignore' => ['title, album', 'genre']])->assertSuccessful();
    }

    #[Test]
    public function failsWithoutAskingWhenNoMediaPathIsSetAndNotInteractive(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', '');

        $this->artisan('koel:scan', ['--no-interaction' => true])->assertExitCode(Command::INVALID);

        self::assertSame('', Setting::get('media_path'));
    }

    #[Test]
    public function scanOnlyTheGivenTags(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);
        create_admin();

        $scanner = Mockery::mock(DirectoryScanner::class);
        $scanner->allows('on');
        $scanner
            ->expects('scan')
            ->with(
                Mockery::any(),
                Mockery::on(
                    static fn (ScanConfiguration $config) => (
                        $config->ignores === [
                            'album',
                            'albumartist',
                            'artist',
                            'cover',
                            'disc',
                            'genre',
                            'lyrics',
                            'title',
                            'title_sort',
                        ]
                    ),
                ),
                Mockery::any(),
            )
            ->andReturn(ScanSummary::make('scan-id', 0, 0, 0));
        $this->instance(DirectoryScanner::class, $scanner);

        $this->artisan('koel:scan', ['--only' => ['track, year']])->assertSuccessful();
    }

    #[Test]
    public function refuseOnlyWithIgnore(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);

        $this->artisan('koel:scan', ['--only' => ['track'], '--ignore' => ['title']])->assertExitCode(Command::INVALID);
    }

    #[Test]
    public function refusePublicWithPrivate(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);

        try {
            $this->artisan('koel:scan', ['--public' => true, '--private' => true])->run();
            self::fail('Scanning should refuse conflicting visibility flags.');
        } catch (InvalidArgumentException $e) {
            self::assertSame('Use either --public or --private, not both.', $e->getMessage());
        }

        $this->assertDatabaseMissing(Song::class, ['is_public' => true]);
    }

    #[Test]
    public function refuseUnknownTagsInOnly(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);

        $this->artisan('koel:scan', ['--only' => ['track,tempo']])->assertExitCode(Command::INVALID);
    }

    #[Test]
    public function refuseEmptyOnly(): void
    {
        config(['koel.storage_driver' => 'local']);
        Setting::set('media_path', $this->mediaPath);

        $this->artisan('koel:scan', ['--only' => [',']])->assertExitCode(Command::INVALID);
    }
}

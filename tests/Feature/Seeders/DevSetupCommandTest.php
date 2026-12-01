<?php

namespace Tests\Feature\Seeders;

use App\Features\Seeders\Console\Commands\DevSetupCommand;
use App\Features\Seeders\Demo\DemoAccounts;
use App\Features\Seeders\Services\DemoMediaInstaller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Organization;
use App\Models\Podcast;
use App\Models\RadioStation;
use App\Models\Setting;
use App\Models\Song;
use App\Models\User;
use App\Services\Radio\RadioStreamConnector;
use App\Services\SettingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\Kernel as FoundationKernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role as PermissionRole;
use Spatie\Permission\PermissionRegistrar;
use Tests\PlusTestCase;
use Tests\TestCase;

use function Tests\sandbox_path;

class DevSetupCommandTest extends TestCase
{
    protected $connectionsToTransact = [];

    public function setUp(): void
    {
        parent::setUp();

        Once::flush();
        Artisan::call('migrate:fresh', ['--force' => true]);

        Http::fake(['*' => Http::response('', 200)]);

        $this->mock(RadioStreamConnector::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('connect')->andReturnUsing(self::openReadableStream(...));
        });

        $this->app->instance(DemoMediaInstaller::class, new DemoMediaInstaller(sandbox_path('demo-media')));

        $this->registerDevSetupCommand();
    }

    protected function tearDown(): void
    {
        Once::flush();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Artisan::call('migrate:fresh', ['--force' => true]);

        parent::tearDown();
    }

    #[Test]
    public function refuseToRunInProductionEvenWithForce(): void
    {
        $this->app['env'] = 'production';
        Setting::set('sentinel', 'untouched');

        $exitCode = Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertNotSame(0, $exitCode);
        self::assertStringContainsString('cannot run in production', $output);
        self::assertSame('untouched', Setting::get('sentinel'));
    }

    #[Test]
    public function cancelWithoutForceLeavesTheDatabaseUntouched(): void
    {
        Setting::set('sentinel', 'untouched');

        $this
            ->artisan('dev:setup')
            ->expectsConfirmation('Do you want to continue?', 'no')
            ->expectsOutputToContain('Cancelled.')
            ->assertSuccessful();

        self::assertSame('untouched', Setting::get('sentinel'));
    }

    #[Test]
    public function forceRebuildsAndSeedsTheDemoData(): void
    {
        $exitCode = Artisan::call('dev:setup', ['--force' => true]);

        self::assertSame(0, $exitCode);
        self::assertSame(8, User::query()->count());
        self::assertSame(4, Artist::query()->count());
        self::assertSame(4, Album::query()->count());
        self::assertSame(12, Song::query()->whereNull('podcast_id')->count());
        self::assertSame(4, RadioStation::query()->count());
        self::assertSame(4, Podcast::query()->count());
        self::assertSame(8, Song::query()->whereNotNull('podcast_id')->count());
        self::assertNotNull(Setting::get('welcome_message'));
        self::assertCount(1, Setting::get('embedded_pages'));
    }

    #[Test]
    public function seedAccountsWithNativeRolesAndTheSharedPassword(): void
    {
        PlusTestCase::enablePlusLicense();

        Artisan::call('dev:setup', ['--force' => true]);

        $expectedRoles = [
            'admin@zapar.test' => 'admin',
            'manager@zapar.test' => 'manager',
            'user@zapar.test' => 'user',
            'guest@zapar.test' => 'guest',
            'aurora@zapar.test' => 'user',
            'tambores@zapar.test' => 'user',
            'neon@zapar.test' => 'user',
            'silvia@zapar.test' => 'user',
        ];

        foreach ($expectedRoles as $email => $role) {
            $user = User::query()->where('email', $email)->sole();

            self::assertSame([$role], $user->getRoleNames()->all());
            self::assertNull($user->getAttribute('email_verified_at'));
            self::assertTrue(Hash::check(DemoAccounts::PASSWORD, $user->password));
            self::assertTrue($user->getDirectPermissions()->isEmpty());
        }

        self::assertFalse(PermissionRole::query()->where('name', 'Moderador')->exists());
    }

    #[Test]
    public function everyArtistGetsAProfileAlbumRadioStationAndPodcast(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);

        foreach (DemoAccounts::artists() as $artistData) {
            $user = User::query()->where('email', $artistData['email'])->sole();
            $artist = Artist::query()->where('user_id', $user->id)->sole();

            self::assertTrue($artist->user->is($user));
            self::assertSame($artistData['name'], $artist->name);

            $album = Album::query()->where('artist_id', $artist->id)->sole();
            $radioStation = RadioStation::query()->where('user_id', $user->id)->sole();
            $podcast = Podcast::query()->where('added_by', $user->id)->sole();

            self::assertSame(3, $album->songs()->count());
            self::assertTrue($radioStation->user->is($user));
            self::assertSame(2, $podcast->episodes()->count());
        }
    }

    #[Test]
    public function seedVariedAndPublishedContent(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);

        $albums = Album::query()->get();

        self::assertCount(1, $albums->filter(static fn (Album $album): bool => $album->name !== ''));
        self::assertCount(3, $albums->filter(static fn (Album $album): bool => $album->name === ''));
        self::assertTrue($albums->every(static fn (Album $album): bool => $album->year === DemoAccounts::ALBUM_YEAR));

        $genreNames = Song::query()
            ->whereNull('podcast_id')
            ->with('genres')
            ->get()
            ->flatMap(static fn (Song $song) => $song->genres->pluck('name'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        self::assertSame(['Pop', 'Rock'], $genreNames);
        self::assertSame(3, Song::query()->whereNull('podcast_id')->doesntHave('genres')->count());
        self::assertSame(12, Song::query()->whereNull('podcast_id')->where('is_public', true)->count());
        self::assertSame(4, RadioStation::query()->where('is_public', true)->count());
    }

    #[Test]
    public function seedOneWelcomeMessageLinkingTheEmbeddedDemoPage(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        $message = Setting::get('welcome_message');
        $pages = Setting::get('embedded_pages');

        self::assertIsArray($message);
        self::assertIsString($message['body']);
        self::assertNotSame('', trim($message['body']));
        self::assertSame(1, substr_count(json_encode($message, JSON_UNESCAPED_SLASHES), '/document/demo'));

        self::assertIsArray($pages);
        self::assertCount(1, $pages);
        self::assertSame('demo', $pages[0]['slug']);

        self::assertStringNotContainsString('Embedded pages: expected 1, found 0.', $output);
        self::assertStringContainsString('Demo ready.', $output);
    }

    #[Test]
    public function printTheDemoUrlAccountsAndPassword(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertStringContainsString(config('app.url'), $output);

        foreach (DemoAccounts::accounts() as $account) {
            self::assertStringContainsString($account['email'], $output);
        }

        self::assertStringContainsString(DemoAccounts::PASSWORD, $output);
        self::assertStringContainsString('admin@zapar.test (verified)', $output);
        self::assertStringContainsString('aurora@zapar.test (verified)', $output);
        self::assertStringNotContainsString('neon@zapar.test (verified)', $output);
        self::assertStringContainsString('Manager (as User — Plus required)', $output);
        self::assertStringContainsString('Guest (as User — Plus required)', $output);
    }

    #[Test]
    public function tolerateAFailingDemoHookAndStillPrintTheSummary(): void
    {
        $blockedImages = sandbox_path('blocked-images');
        File::put($blockedImages, 'not a directory');

        config(['filesystems.disks.images.root' => $blockedImages]);
        Storage::forgetDisk('images');

        $this->registerDevSetupCommand();

        $exitCode = Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('could not be seeded', $output);
        self::assertStringContainsString('not writable', $output);

        foreach (DemoAccounts::accounts() as $account) {
            self::assertStringContainsString($account['email'], $output);
        }

        self::assertStringContainsString(DemoAccounts::PASSWORD, $output);
        self::assertStringContainsString('Demo ready.', $output);
    }

    #[Test]
    public function warnOnUnreachableDemoRadioStreamsAndStillCreateTheStations(): void
    {
        $this->mock(RadioStreamConnector::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('connect')->andReturn(false);
        });

        $this->registerDevSetupCommand();

        $exitCode = Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertSame(4, substr_count($output, 'did not respond. The station will still be created.'));
        self::assertSame(4, RadioStation::query()->count());
    }

    #[Test]
    public function seedVerifiedAndUnverifiedDemoAccounts(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);

        $accounts = DemoAccounts::accounts();
        $users = User::query()->whereIn('email', array_column($accounts, 'email'))->get()->keyBy('email');

        $expected = array_column($accounts, 'verified', 'email');
        $verified = $users->map(static fn (User $user): bool => $user->verified)->all();
        $publishUploads = $users->map(static fn (User $user): bool => $user->preferences->makeUploadsPublic)->all();

        ksort($expected);
        ksort($verified);
        ksort($publishUploads);

        self::assertSame($expected, $verified);
        self::assertSame($expected, $publishUploads);
        self::assertCount(2, $users->filter(static fn (User $user): bool => $user->verified));
        self::assertTrue($users['admin@zapar.test']->shouldPublishUploads());
        self::assertTrue($users['aurora@zapar.test']->shouldPublishUploads());
        self::assertFalse($users['user@zapar.test']->shouldPublishUploads());
        self::assertFalse($users['neon@zapar.test']->shouldPublishUploads());
    }

    #[Test]
    public function demoAccountsLogInAndFetchTheirInitialData(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);

        foreach (DemoAccounts::accounts() as $account) {
            $response = $this->postJson('/api/me', [
                'email' => $account['email'],
                'password' => DemoAccounts::PASSWORD,
            ])->assertOk();

            $this->withToken($response->json('token'))->getJson('/api/data')->assertOk();
        }
    }

    #[Test]
    public function demoPlusAccountsLogInAndFetchTheirInitialData(): void
    {
        PlusTestCase::enablePlusLicense();

        Artisan::call('dev:setup', ['--force' => true]);

        $this->assertAccountLogsInAndFetchesInitialData('manager@zapar.test');
        $this->assertAccountLogsInAndFetchesInitialData('guest@zapar.test');
    }

    #[Test]
    public function printTheRequestedRolesWhenPlusIsAvailable(): void
    {
        PlusTestCase::enablePlusLicense();

        Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertStringNotContainsString('Plus required', $output);
        self::assertStringContainsString('Manager', $output);
        self::assertStringContainsString('Guest', $output);
    }

    #[Test]
    public function runningTwiceKeepsTheSameNaturalKeysWithoutDuplicates(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);
        $firstRun = $this->naturalKeys();

        Once::flush();

        Artisan::call('dev:setup', ['--force' => true]);
        $secondRun = $this->naturalKeys();

        self::assertSame($firstRun, $secondRun);
        self::assertCount(8, $firstRun['user_emails']);
        self::assertCount(4, $firstRun['artists']);
        self::assertCount(4, $firstRun['albums']);
        self::assertCount(12, $firstRun['songs']);
        self::assertCount(4, $firstRun['radio_urls']);
        self::assertCount(4, $firstRun['podcast_urls']);
        self::assertCount(8, $firstRun['episode_guids']);
    }

    #[Test]
    public function tolerateAnUnwritableMediaRootAndStillSeedTheRest(): void
    {
        $blockedParent = sandbox_path('blocked-media');
        File::put($blockedParent, 'not a directory');

        $this->app->instance(DemoMediaInstaller::class, new DemoMediaInstaller($blockedParent . '/root'));
        $this->registerDevSetupCommand();

        $exitCode = Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Demo media could not be installed', $output);
        self::assertSame(8, User::query()->count());
        self::assertSame(4, Album::query()->count());
        self::assertSame(12, Song::query()->whereNull('podcast_id')->count());
        self::assertCount(1, Setting::get('embedded_pages'));
    }

    #[Test]
    public function warnAboutMissingFeatureHooksAndSeedTheInstalledOnes(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);
        $output = Artisan::output();

        self::assertSame(0, substr_count($output, 'Branding is not installed.'));
        self::assertSame(1, substr_count($output, 'Promo Banner is not installed.'));
        self::assertSame(0, substr_count($output, 'Remove Plus is not installed.'));
        self::assertSame(1, substr_count($output, 'Branding: seeded demo identity'));
        self::assertSame(1, substr_count($output, 'Remove Plus: seeded reproducible state'));

        $brandingSettings = $this->app->make(SettingService::class)->settingGroup('branding-identity')->read();

        self::assertSame('Zapar Demo', $brandingSettings['name']);
        self::assertSame(
            ['logo' => true, 'cover' => true, 'favicon' => true, 'share_image' => true],
            $brandingSettings['has_custom'],
        );

        $storedBranding = Setting::get('branding', Organization::default());
        self::assertIsArray($storedBranding);

        foreach (['logo', 'cover', 'favicon', 'share_image'] as $field) {
            self::assertTrue(Storage::disk('images')->exists($storedBranding[$field]));
        }

        $removePlusSettings = $this->app->make(SettingService::class)->settingGroup('remove-plus')->read();

        self::assertSame(
            [
                'remove_plus' => false,
                'hide_plus_prompts' => false,
                'hide_attribution' => false,
                'hide_sponsorship_bar' => false,
            ],
            $removePlusSettings,
        );
    }

    #[Test]
    public function keepTheDemoBrandingImageCountAndContentsStableAcrossRuns(): void
    {
        Artisan::call('dev:setup', ['--force' => true]);
        $firstRun = $this->demoBrandingState();

        Once::flush();

        Artisan::call('dev:setup', ['--force' => true]);
        $secondRun = $this->demoBrandingState();

        self::assertSame($firstRun, $secondRun);
        self::assertSame($firstRun['routes'], $secondRun['routes']);
        self::assertSame('Zapar Demo', $firstRun['name']);
        self::assertSame(
            ['logo' => true, 'cover' => true, 'favicon' => true, 'share_image' => true],
            $firstRun['has_custom'],
        );
        self::assertSame(4, $firstRun['image_count']);
        self::assertCount(4, $firstRun['contents']);
        self::assertCount(4, array_unique($firstRun['contents']));
        self::assertCount(4, array_unique($firstRun['routes']));
    }

    /**
     * @return array{
     *     name: string,
     *     has_custom: array<string, bool>,
     *     contents: list<string>,
     *     routes: list<string>,
     *     image_count: int
     * }
     */
    private function demoBrandingState(): array
    {
        $identity = $this->app->make(SettingService::class)->settingGroup('branding-identity')->read();
        $storedBranding = Setting::get('branding', Organization::default());

        $contents = collect(['logo', 'cover', 'favicon', 'share_image'])
            ->map(static fn (string $field): string => hash(
                'sha256',
                (string) Storage::disk('images')->get($storedBranding[$field]),
            ))
            ->sort()
            ->values()
            ->all();

        $routes = collect(['logo', 'cover', 'favicon', 'share_image'])->map(
            static fn (string $field): string => (string) $identity[$field],
        )->all();

        return [
            'name' => $identity['name'],
            'has_custom' => $identity['has_custom'],
            'contents' => $contents,
            'routes' => $routes,
            'image_count' => count(Storage::disk('images')->allFiles()),
        ];
    }

    private function assertAccountLogsInAndFetchesInitialData(string $email): void
    {
        $response = $this->postJson('/api/me', [
            'email' => $email,
            'password' => DemoAccounts::PASSWORD,
        ])->assertOk();

        $this->withToken($response->json('token'))->getJson('/api/data')->assertOk();
    }

    /**
     * The seeder closes the stream, so each call needs its own to keep reading as success.
     *
     * @return resource|false
     */
    private static function openReadableStream(): mixed
    {
        return fopen('php://memory', 'r');
    }

    private function registerDevSetupCommand(): void
    {
        /** @var FoundationKernel $kernel */
        $kernel = $this->app->make(Kernel::class);

        $kernel->registerCommand($this->app->make(DevSetupCommand::class));
    }

    /**
     * @return array{
     *     user_emails: list<string>,
     *     verified: array<string, bool>,
     *     artists: list<string>,
     *     albums: list<string>,
     *     songs: list<string>,
     *     radio_urls: list<string>,
     *     podcast_urls: list<string>,
     *     episode_guids: list<string>
     * }
     */
    private function naturalKeys(): array
    {
        return [
            'user_emails' => User::query()->orderBy('email')->pluck('email')->all(),
            'verified' => User::query()->orderBy('email')->pluck('verified', 'email')->all(),
            'artists' => Artist::query()->orderBy('name')->pluck('name')->all(),
            'albums' => Album::query()->orderBy('name')->pluck('name')->all(),
            'songs' => Song::query()->whereNull('podcast_id')->orderBy('path')->pluck('path')->all(),
            'radio_urls' => RadioStation::query()->orderBy('url')->pluck('url')->all(),
            'podcast_urls' => Podcast::query()->orderBy('url')->pluck('url')->all(),
            'episode_guids' => Song::query()
                ->whereNotNull('podcast_id')
                ->orderBy('episode_guid')
                ->pluck('episode_guid')
                ->all(),
        ];
    }
}

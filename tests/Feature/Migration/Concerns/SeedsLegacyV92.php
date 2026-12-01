<?php

namespace Tests\Feature\Migration\Concerns;

use App\Enums\Acl\Role;
use App\Models\Organization;
use App\Services\Upgrade\LegacyV92Profile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;

// @mago-ignore lint:cyclomatic-complexity,kan-defect
trait SeedsLegacyV92
{
    /**
     * @return array<string, mixed>
     */
    protected function seedLegacyV92(): array
    {
        $now = CarbonImmutable::parse('2026-05-16 12:00:00');
        $this->addLegacySchema();
        $this->addLegacyMigrations();

        $organization = Organization::default();
        $users = $this->seedUsers($organization, $now);
        $roles = $this->seedRoles();
        $this->seedRoleAssignments($users, $roles);
        $artists = $this->seedArtists($users, $now);
        $albums = $this->seedAlbums($artists, $users, $now);
        $podcasts = $this->seedPodcasts($users, $now);
        $songs = $this->seedSongs($albums, $artists, $podcasts, $users, $now);
        $this->seedRadioStations($users, $now);
        $playlists = $this->seedPlaylists($users, $songs, $now);
        $this->seedGenres($songs);
        $this->seedFavorites($users, $songs, $now);
        $this->seedInteractions($users, $songs, $now);
        $this->seedPodcastUsers($users, $podcasts, $now);
        $this->seedQueueStates($users, $songs, $now);
        $this->seedAudits($users, $songs, $now);
        $this->seedTokens($users, $now);
        $this->seedSettings($organization);
        $this->seedConsentLogs($users, $now);

        return [
            'organization_id' => $organization->id,
            'users' => $users,
            'roles' => $roles,
            'artists' => $artists,
            'albums' => $albums,
            'podcasts' => $podcasts,
            'songs' => $songs,
            'playlists' => $playlists,
        ];
    }

    private function addLegacySchema(): void
    {
        if (!Schema::hasTable('user_consent_logs')) {
            Schema::create('user_consent_logs', static function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->string('consent_type');
                $table->string('version')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->boolean('accepted');
                $table->timestamps();

                $table->index(['user_id', 'consent_type']);
            });
        }

        if (!Schema::hasTable('manager_artist')) {
            Schema::create('manager_artist', static function (Blueprint $table): void {
                $table->unsignedInteger('manager_id');
                $table->unsignedInteger('artist_id');
                $table->timestamps();

                $table->unique(['manager_id', 'artist_id']);
            });
        }

        if (!Schema::hasTable('licenses')) {
            Schema::create('licenses', static function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->text('key');
                $table->string('hash')->nullable()->unique();
                $table->text('instance')->nullable();
                $table->text('meta')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        $this->addLegacyColumns('users', [
            'terms_accepted_at' => static fn (Blueprint $table) => $table->timestamp('terms_accepted_at')->nullable(),
            'privacy_accepted_at' => static fn (Blueprint $table) => $table
                ->timestamp('privacy_accepted_at')
                ->nullable(),
            'age_verified_at' => static fn (Blueprint $table) => $table->timestamp('age_verified_at')->nullable(),
        ]);

        $this->addLegacyColumns('songs', [
            'uploaded_by_id' => static fn (Blueprint $table) => $table->unsignedInteger('uploaded_by_id')->nullable(),
            'artist_user_id' => static fn (Blueprint $table) => $table->unsignedInteger('artist_user_id')->nullable(),
            'cover' => static fn (Blueprint $table) => $table->string('cover')->default(''),
        ]);

        $this->addLegacyColumns('radio_stations', [
            'stream_host' => static fn (Blueprint $table) => $table->string('stream_host')->nullable(),
            'uploaded_by_id' => static fn (Blueprint $table) => $table->unsignedInteger('uploaded_by_id')->nullable(),
        ]);

        $this->addLegacyColumns('podcasts', [
            'is_public' => static fn (Blueprint $table) => $table->boolean('is_public')->default(false),
        ]);
    }

    /**
     * @param array<string, callable(Blueprint): mixed> $columns
     */
    private function addLegacyColumns(string $table, array $columns): void
    {
        foreach ($columns as $column => $definition) {
            if (Schema::hasColumn($table, $column)) {
                continue;
            }

            Schema::table($table, static function (Blueprint $blueprint) use ($definition): void {
                $definition($blueprint);
            });
        }
    }

    private function addLegacyMigrations(): void
    {
        $rows = array_map(static fn (string $migration): array => [
            'migration' => $migration,
            'batch' => 9,
        ], LegacyV92Profile::LEGACY_MIGRATIONS);

        $this->insertRows('migrations', $rows);
    }

    /**
     * @return array<string, int|list<int>>
     */
    // @mago-ignore lint:halstead
    private function seedUsers(Organization $organization, CarbonImmutable $now): array
    {
        $users = [];

        for ($id = 1; $id <= 144; $id++) {
            $isAdmin = $id === 1;
            $isManager = $id >= 2 && $id <= 4;
            $isModerator = $id === 5;
            $isArtist = $id >= 6 && $id <= 30;
            $isVerified = $isManager || $isArtist && $id <= 14;
            $isAnonymous = $id >= 118;
            $hasEmptyPassword = $id >= 31 && $id <= 129;
            $email = $isAnonymous
                ? sprintf('legacy-user-%d@anonymous.koel.dev', $id)
                : sprintf('legacy-user-%d@example.test', $id);

            $users[] = [
                'id' => $id,
                'organization_id' => $organization->id,
                'public_id' => Str::uuid()->toString(),
                'name' => sprintf('Legacy User %d', $id),
                'email' => $email,
                'password' => $hasEmptyPassword ? '' : '$2y$10$abcdefghijklmnopqrstuv',
                'preferences' => null,
                'created_at' => $now->subDays(144 - $id)->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'invitation_token' => null,
                'invited_at' => null,
                'invitation_accepted_at' => null,
                'invited_by_id' => $id >= 140 ? 1 : null,
                'avatar' => null,
                'sso_provider' => $hasEmptyPassword && !$isAnonymous ? 'Google' : null,
                'sso_id' => $hasEmptyPassword && !$isAnonymous ? 'sso-' . $id : null,
                'verified' => $isVerified,
                'terms_accepted_at' => $id >= 20 && $id <= 40 ? $now->toDateTimeString() : null,
                'privacy_accepted_at' => $id >= 20 && $id <= 40 ? $now->toDateTimeString() : null,
                'age_verified_at' => $id >= 20 && $id <= 40 ? $now->toDateTimeString() : null,
            ];
        }

        $this->insertRows('users', $users);

        return [
            'admin' => 1,
            'managers' => [2, 3, 4],
            'moderator' => 5,
            'artists' => range(6, 30),
            'users' => range(31, 144),
            'verified' => [2, 3, 4, ...range(6, 14)],
            'anonymous' => range(118, 144),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function seedRoles(): array
    {
        foreach ([Role::ADMIN, Role::MANAGER, Role::USER] as $role) {
            RoleModel::findOrCreate($role->value, 'api');
        }

        foreach (['moderator', 'artist'] as $role) {
            RoleModel::findOrCreate($role, 'api');
        }

        foreach ([
            'manage all users',
            'manage org users',
            'manage artists',
            'upload content',
            'publish content',
        ] as $permission) {
            PermissionModel::findOrCreate($permission, 'api');
        }

        return RoleModel::query()->pluck('id', 'name')->all();
    }

    /**
     * @param array<string, mixed> $users
     * @param array<string, int> $roles
     */
    private function seedRoleAssignments(array $users, array $roles): void
    {
        $rows = [['role_id' => $roles['admin'], 'model_type' => 'App\\Models\\User', 'model_id' => $users['admin']]];

        foreach ($users['managers'] as $id) {
            $rows[] = ['role_id' => $roles['manager'], 'model_type' => 'App\\Models\\User', 'model_id' => $id];
        }

        $rows[] = [
            'role_id' => $roles['moderator'],
            'model_type' => 'App\\Models\\User',
            'model_id' => $users['moderator'],
        ];

        foreach ($users['artists'] as $id) {
            $rows[] = ['role_id' => $roles['artist'], 'model_type' => 'App\\Models\\User', 'model_id' => $id];
        }

        foreach ($users['users'] as $id) {
            $rows[] = ['role_id' => $roles['user'], 'model_type' => 'App\\Models\\User', 'model_id' => $id];
        }

        $this->insertRows('model_has_roles', $rows);
    }

    /**
     * @param array<string, mixed> $users
     *
     * @return list<string>
     */
    private function seedArtists(array $users, CarbonImmutable $now): array
    {
        $artists = [];

        for ($index = 0; $index < 15; $index++) {
            $artists[] = Str::ulid()->toString();
        }

        $rows = [];

        foreach ($artists as $index => $id) {
            $rows[] = [
                'id' => $id,
                'name' => sprintf('Legacy Artist %d', $index + 1),
                'image' => null,
                'user_id' => $users['artists'][$index % count($users['artists'])],
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('artists', $rows);

        return $artists;
    }

    /**
     * @param list<string> $artists
     * @param array<string, mixed> $users
     *
     * @return list<string>
     */
    private function seedAlbums(array $artists, array $users, CarbonImmutable $now): array
    {
        $albums = [];

        for ($index = 0; $index < 18; $index++) {
            $albums[] = Str::ulid()->toString();
        }

        $rows = [];

        foreach ($albums as $index => $id) {
            $rows[] = [
                'id' => $id,
                'name' => sprintf('Legacy Album %d', $index + 1),
                'cover' => '',
                'artist_id' => $artists[$index % count($artists)],
                'artist_name' => sprintf('Legacy Artist %d', ($index % count($artists)) + 1),
                'year' => 2020,
                'user_id' => $users['artists'][$index % count($users['artists'])],
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('albums', $rows);

        return $albums;
    }

    /**
     * @param array<string, mixed> $users
     *
     * @return list<string>
     */
    private function seedPodcasts(array $users, CarbonImmutable $now): array
    {
        $podcasts = [];

        for ($index = 0; $index < 3; $index++) {
            $podcasts[] = Str::uuid()->toString();
        }

        $rows = [];

        foreach ($podcasts as $index => $id) {
            $rows[] = [
                'id' => $id,
                'url' => sprintf('https://feeds.example.test/podcast-%d.xml', $index + 1),
                'link' => sprintf('https://example.test/podcast-%d', $index + 1),
                'title' => sprintf('Legacy Podcast %d', $index + 1),
                'image' => sprintf('https://example.test/podcast-%d.jpg', $index + 1),
                'author' => 'Legacy Author',
                'description' => 'Legacy podcast description',
                'categories' => '[]',
                'explicit' => false,
                'language' => 'es',
                'metadata' => '{}',
                'added_by' => $users['managers'][0],
                'last_synced_at' => $now->toDateTimeString(),
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'is_public' => true,
            ];
        }

        $this->insertRows('podcasts', $rows);

        return $podcasts;
    }

    /**
     * @param list<string> $albums
     * @param list<string> $artists
     * @param list<string> $podcasts
     * @param array<string, mixed> $users
     *
     * @return array{public: list<string>, private: list<string>, local: list<string>, episodes: list<string>}
     */
    // @mago-ignore lint:halstead
    private function seedSongs(
        array $albums,
        array $artists,
        array $podcasts,
        array $users,
        CarbonImmutable $now,
    ): array {
        $rows = [];
        $public = [];
        $private = [];
        $local = [];
        $episodes = [];

        for ($index = 0; $index < 155; $index++) {
            $id = Str::uuid()->toString();
            $episodes[] = $id;
            $public[] = $id;

            $rows[] = [
                'id' => $id,
                'album_id' => null,
                'title' => sprintf('Legacy Episode %d', $index + 1),
                'length' => 90.0,
                'track' => null,
                'disc' => 1,
                'lyrics' => '',
                'path' => sprintf('https://cdn.example.test/episode-%d.mp3', $index + 1),
                'hash' => null,
                'mtime' => 1,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'artist_id' => null,
                'year' => null,
                'cover' => '',
                'owner_id' => null,
                'is_public' => true,
                'storage' => null,
                'podcast_id' => $podcasts[$index % count($podcasts)],
                'episode_guid' => sprintf('guid-%d', $index + 1),
                'episode_metadata' => '{}',
                'folder_id' => null,
                'mime_type' => 'audio/mpeg',
                'artist_name' => null,
                'album_name' => null,
                'file_size' => 1024,
                'uploaded_by_id' => null,
                'artist_user_id' => null,
            ];
        }

        for ($index = 0; $index < 97; $index++) {
            $id = Str::uuid()->toString();
            $local[] = $id;
            $isPublic = $index < 88;

            if ($isPublic) {
                $public[] = $id;
            } else {
                $private[] = $id;
            }

            $rows[] = [
                'id' => $id,
                'album_id' => $albums[$index % count($albums)],
                'title' => sprintf('Legacy Local Song %d', $index + 1),
                'length' => 180.0,
                'track' => $index + 1,
                'disc' => 1,
                'lyrics' => '',
                'path' => sprintf('/legacy/media/local-%d.mp3', $index + 1),
                'hash' => null,
                'mtime' => 1,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'artist_id' => $artists[$index % count($artists)],
                'year' => 2020,
                'cover' => $index < 39 ? sprintf('cover-%d.webp', $index + 1) : '',
                'owner_id' => $index === 0 ? null : $users['managers'][0],
                'is_public' => $isPublic,
                'storage' => null,
                'podcast_id' => null,
                'episode_guid' => null,
                'episode_metadata' => null,
                'folder_id' => null,
                'mime_type' => 'audio/mpeg',
                'artist_name' => sprintf('Legacy Artist %d', ($index % count($artists)) + 1),
                'album_name' => sprintf('Legacy Album %d', ($index % count($albums)) + 1),
                'file_size' => 2048,
                'uploaded_by_id' => $users['managers'][0],
                'artist_user_id' => null,
            ];
        }

        $this->insertRows('songs', $rows, 25);

        return [
            'public' => $public,
            'private' => $private,
            'local' => $local,
            'episodes' => $episodes,
        ];
    }

    /**
     * @param array<string, mixed> $users
     */
    private function seedRadioStations(array $users, CarbonImmutable $now): void
    {
        $rows = [];

        for ($index = 0; $index < 3; $index++) {
            $rows[] = [
                'id' => Str::ulid()->toString(),
                'user_id' => $users['managers'][0],
                'name' => sprintf('Legacy Radio %d', $index + 1),
                'url' => sprintf('https://radio-%d.example.test/stream', $index + 1),
                'stream_host' => sprintf('https://radio-%d.example.test', $index + 1),
                'logo' => null,
                'description' => 'Legacy radio',
                'is_public' => true,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'stream_origins' => null,
                'uploaded_by_id' => $users['managers'][0],
            ];
        }

        $this->insertRows('radio_stations', $rows);
    }

    /**
     * @param array<string, mixed> $users
     * @param array<string, mixed> $songs
     *
     * @return list<string>
     */
    private function seedPlaylists(array $users, array $songs, CarbonImmutable $now): array
    {
        $playlists = [Str::uuid()->toString(), Str::uuid()->toString()];
        $rows = [];

        foreach ($playlists as $index => $id) {
            $rows[] = [
                'id' => $id,
                'name' => sprintf('Legacy Playlist %d', $index + 1),
                'description' => 'Legacy playlist',
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('playlists', $rows);

        $pivotRows = [];

        foreach ($playlists as $index => $id) {
            $pivotRows[] = [
                'user_id' => $users['managers'][0],
                'playlist_id' => $id,
                'role' => 'owner',
                'position' => $index,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('playlist_user', $pivotRows);

        $this->insertRows('playlist_song', [[
            'playlist_id' => $playlists[0],
            'song_id' => $songs['public'][0],
            'user_id' => $users['managers'][0],
            'position' => 0,
            'created_at' => $now->toDateTimeString(),
            'updated_at' => $now->toDateTimeString(),
        ]]);

        return $playlists;
    }

    /**
     * @param array<string, mixed> $songs
     */
    private function seedGenres(array $songs): void
    {
        $rows = [];

        for ($index = 0; $index < 21; $index++) {
            $rows[] = [
                'public_id' => Str::ulid()->toString(),
                'name' => sprintf('Legacy Genre %d', $index + 1),
            ];
        }

        $this->insertRows('genres', $rows);

        $genreIds = DB::table('genres')->orderBy('id')->pluck('id')->all();
        $pairs = [];

        for ($index = 0; $index < 87; $index++) {
            $pairs[] = [
                'song_id' => $songs['public'][$index % count($songs['public'])],
                'genre_id' => $genreIds[$index % count($genreIds)],
            ];
        }

        $this->insertRows('genre_song', $pairs);
    }

    /**
     * @param array<string, mixed> $users
     * @param array<string, mixed> $songs
     */
    private function seedFavorites(array $users, array $songs, CarbonImmutable $now): void
    {
        $rows = [];

        for ($index = 0; $index < 20; $index++) {
            $rows[] = [
                'user_id' => $users['users'][$index],
                'favoriteable_id' => $songs['public'][$index],
                'favoriteable_type' => 'playable',
                'created_at' => $now->toDateTimeString(),
                'position' => $index,
            ];
        }

        $this->insertRows('favorites', $rows);
    }

    /**
     * @param array<string, mixed> $users
     * @param array<string, mixed> $songs
     */
    private function seedInteractions(array $users, array $songs, CarbonImmutable $now): void
    {
        $rows = [];
        $allSongs = [...$songs['public'], ...$songs['private']];

        for ($index = 0; $index < 263; $index++) {
            $rows[] = [
                'user_id' => $users['users'][$index % count($users['users'])],
                'song_id' => $allSongs[$index % count($allSongs)],
                'play_count' => 1,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
                'last_played_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('interactions', $rows);
    }

    /**
     * @param array<string, mixed> $users
     * @param list<string> $podcasts
     */
    private function seedPodcastUsers(array $users, array $podcasts, CarbonImmutable $now): void
    {
        $rows = [];

        for ($index = 0; $index < 24; $index++) {
            $rows[] = [
                'user_id' => $users['users'][$index],
                'podcast_id' => $podcasts[$index % count($podcasts)],
                'state' => '{}',
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('podcast_user', $rows);
    }

    /**
     * @param array<string, mixed> $users
     * @param array<string, mixed> $songs
     */
    private function seedQueueStates(array $users, array $songs, CarbonImmutable $now): void
    {
        $rows = [];

        for ($index = 0; $index < 142; $index++) {
            $rows[] = [
                'user_id' => $users['users'][$index % count($users['users'])],
                'song_ids' => json_encode([$songs['public'][$index]]),
                'current_song_id' => $songs['public'][$index],
                'playback_position' => 0,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('queue_states', $rows);
    }

    /**
     * @param array<string, mixed> $users
     * @param array<string, mixed> $songs
     */
    private function seedAudits(array $users, array $songs, CarbonImmutable $now): void
    {
        $rows = [];

        for ($index = 0; $index < 1168; $index++) {
            $rows[] = [
                'user_type' => 'App\\Models\\User',
                'user_id' => $users['admin'],
                'event' => 'updated',
                'auditable_type' => 'App\\Models\\Song',
                'auditable_id' => $songs['public'][$index % count($songs['public'])],
                'old_values' => '{}',
                'new_values' => '{}',
                'url' => null,
                'ip_address' => null,
                'user_agent' => null,
                'tags' => null,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('audits', $rows, 40);
    }

    /**
     * @param array<string, mixed> $users
     */
    private function seedTokens(array $users, CarbonImmutable $now): void
    {
        $rows = [];

        for ($index = 0; $index < 568; $index++) {
            $rows[] = [
                'tokenable_type' => 'App\\Models\\User',
                'tokenable_id' => $users['users'][$index % count($users['users'])],
                'name' => 'legacy-token',
                'token' => hash('sha256', 'legacy-token-' . $index),
                'abilities' => '["*"]',
                'last_used_at' => null,
                'expires_at' => null,
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        $this->insertRows('personal_access_tokens', $rows);
    }

    private function seedSettings(Organization $organization): void
    {
        $rows = [
            [
                'organization_id' => $organization->id,
                'key' => 'branding',
                'value' => json_encode([
                    'name' => 'Legacy Brand',
                    'logo' => 'legacy-logo.webp',
                    'cover' => 'legacy-cover.webp',
                    'favicon' => null,
                ]),
            ],
            [
                'organization_id' => null,
                'key' => 'google_doc_pages',
                'value' => json_encode([
                    [
                        'title' => 'Legacy Terms',
                        'slug' => 'terms',
                        'embed_url' => 'https://docs.example.test/terms',
                        'default_back_url' => null,
                    ],
                ]),
            ],
            ['organization_id' => null, 'key' => 'media_path', 'value' => json_encode('/legacy/media')],
            [
                'organization_id' => null,
                'key' => 'opengraph',
                'value' => json_encode(['description' => 'Legacy description']),
            ],
            ['organization_id' => null, 'key' => 'privacy_url', 'value' => json_encode('/#/document/privacy')],
            ['organization_id' => null, 'key' => 'terms_url', 'value' => json_encode('/#/document/terms')],
            [
                'organization_id' => null,
                'key' => 'welcome_message',
                'value' => json_encode('Welcome to the legacy site'),
            ],
            [
                'organization_id' => null,
                'key' => 'welcome_message_variables',
                'value' => json_encode([['name' => 'contact', 'url' => 'mailto:legacy@example.test']]),
            ],
        ];

        $this->insertRows('settings', $rows);
    }

    /**
     * @param array<string, mixed> $users
     */
    private function seedConsentLogs(array $users, CarbonImmutable $now): void
    {
        $rows = [];
        $types = ['terms', 'privacy', 'age_verification'];

        for ($userId = 1; $userId <= 131; $userId++) {
            foreach ($types as $type) {
                $rows[] = [
                    'user_id' => $userId,
                    'consent_type' => $type,
                    'version' => '1.0',
                    'ip_address' => null,
                    'user_agent' => null,
                    'accepted' => true,
                    'created_at' => $now->toDateTimeString(),
                    'updated_at' => $now->toDateTimeString(),
                ];
            }
        }

        for ($userId = 1; $userId <= 5; $userId++) {
            foreach ($types as $type) {
                $rows[] = [
                    'user_id' => $userId,
                    'consent_type' => $type,
                    'version' => '1.0',
                    'ip_address' => null,
                    'user_agent' => null,
                    'accepted' => true,
                    'created_at' => $now->addDay()->toDateTimeString(),
                    'updated_at' => $now->addDay()->toDateTimeString(),
                ];
            }
        }

        $this->insertRows('user_consent_logs', $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function insertRows(string $table, array $rows, int $chunkSize = 25): void
    {
        $columns = Schema::getColumnListing($table);

        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $filtered = array_map(static fn (array $row): array => array_intersect_key(
                $row,
                array_flip($columns),
            ), $chunk);

            DB::table($table)->insert($filtered);
        }
    }
}

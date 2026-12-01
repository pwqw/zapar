<?php

namespace App\Services\Upgrade;

use Illuminate\Support\Facades\File;

final class LegacyV92Profile
{
    public const string SOURCE_VERSION = '9.2';

    /**
     * Migrations that exist in the v9.2 database but were never shipped in `main`.
     *
     * The production dump applied 101 migrations while the v9.2 tag shipped 100 files, so a database
     * can legitimately carry names that the repository cannot resolve. Anything outside this list and
     * the repository is unknown and must abort the upgrade.
     */
    public const array LEGACY_MIGRATIONS = [
        '2026_01_15_100000_create_manager_artist_table',
        '2026_01_15_100100_add_uploaded_by_to_artifacts',
        '2026_01_15_100200_update_roles_and_permissions',
        '2026_01_16_115244_migrate_existing_user_roles_to_new_system',
        '2026_01_16_195645_add_verified_to_users_table',
        '2026_01_16_200151_set_default_verified_value_for_existing_users',
        '2026_01_16_231549_add_is_public_to_podcasts_table',
        '2026_01_18_171314_add_artist_user_id_to_songs_table',
        '2026_01_19_122025_add_stream_host_to_radio_stations_table',
        '2026_01_27_142930_drop_licenses_table',
        '2026_01_27_184515_add_consent_fields_to_users_table',
        '2026_01_27_184516_create_user_consent_logs_table',
        '2026_02_02_200550_add_cover_to_songs_table',
    ];

    public const array ROLE_MAP = [
        'admin' => 'admin',
        'manager' => 'manager',
        'moderator' => 'manager',
        'artist' => 'manager',
        'user' => 'user',
    ];

    public const array REQUIRED_TABLES = [
        'agent_conversation_messages',
        'agent_conversations',
        'albums',
        'artists',
        'audits',
        'duplicate_uploads',
        'embeds',
        'failed_jobs',
        'favorites',
        'folders',
        'genre_song',
        'genres',
        'interactions',
        'jobs',
        'licenses',
        'manager_artist',
        'migrations',
        'model_has_permissions',
        'model_has_roles',
        'organizations',
        'password_resets',
        'permissions',
        'personal_access_tokens',
        'playlist_collaboration_tokens',
        'playlist_folders',
        'playlist_playlist_folder',
        'playlist_song',
        'playlist_user',
        'playlists',
        'podcast_user',
        'podcasts',
        'queue_states',
        'radio_stations',
        'role_has_permissions',
        'roles',
        'settings',
        'songs',
        'themes',
        'transcodes',
        'user_consent_logs',
        'users',
    ];

    public const array LEGACY_COLUMNS = [
        'users' => [
            'verified',
            'terms_accepted_at',
            'privacy_accepted_at',
            'age_verified_at',
        ],
        'songs' => [
            'uploaded_by_id',
            'artist_user_id',
            'cover',
        ],
        'radio_stations' => [
            'stream_host',
            'uploaded_by_id',
        ],
        'podcasts' => [
            'is_public',
        ],
    ];

    public const array LEGACY_SETTINGS = [
        'branding',
        'google_doc_pages',
        'media_path',
        'opengraph',
        'privacy_url',
        'terms_url',
        'welcome_message',
        'welcome_message_variables',
    ];

    public const array MAPPED_SETTINGS = [
        'branding' => 'branding',
        'google_doc_pages' => 'embedded_pages',
        'media_path' => 'media_path',
        'opengraph' => 'branding.description',
        'privacy_url' => 'legal_privacy_url',
        'terms_url' => 'legal_terms_url',
        'welcome_message' => 'welcome_message',
        'welcome_message_variables' => 'welcome_message',
    ];

    public const string MARKER_KEY = 'zapar_upgrade_data';

    public const string LOCK_KEY = 'zapar_upgrade_data_lock';

    public const array EXPECTED_TABLE_COUNTS = [
        'users' => 144,
        'songs' => 252,
        'albums' => 18,
        'artists' => 15,
        'playlists' => 2,
        'radio_stations' => 3,
        'podcasts' => 3,
        'favorites' => 20,
        'interactions' => 263,
        'genre_song' => 87,
        'podcast_user' => 24,
        'queue_states' => 142,
        'audits' => 1168,
        'personal_access_tokens' => 568,
        'user_consent_logs' => 408,
        'model_has_roles' => 144,
        'organizations' => 1,
        'roles' => 6,
        'permissions' => 10,
    ];

    public const int EXPECTED_SETTINGS_MINIMUM = 8;

    public const array EXPECTED_ROLE_COUNTS = [
        'admin' => 1,
        'manager' => 3,
        'moderator' => 1,
        'artist' => 25,
        'user' => 114,
    ];

    public const int EXPECTED_VERIFIED_TOTAL = 12;

    public const array EXPECTED_VERIFIED_BY_ROLE = [
        'manager' => 3,
        'artist' => 9,
    ];

    public const array EXPECTED_VISIBILITY = [
        'songs_public' => 243,
        'songs_private' => 9,
        'radios_public' => 3,
        'radios_total' => 3,
        'podcasts_public' => 3,
        'podcasts_total' => 3,
    ];

    public static function normalizeVersion(string $version): ?string
    {
        $normalized = strtolower(trim($version));
        $normalized = ltrim($normalized, 'v');

        return match ($normalized) {
            '9.2', '9.2.0' => self::SOURCE_VERSION,
            default => null,
        };
    }

    /** @return list<string> */
    public static function repositoryMigrations(): array
    {
        $directories = [
            database_path('migrations'),
            ...File::glob(app_path('Features/*/database/migrations')),
        ];

        $migrations = [];

        foreach ($directories as $directory) {
            foreach (File::glob($directory . '/*.php') as $file) {
                $migrations[] = basename($file, '.php');
            }
        }

        $migrations = array_values(array_unique($migrations));
        sort($migrations);

        return $migrations;
    }

    /** @return list<string> */
    public static function knownMigrations(): array
    {
        $migrations = [
            ...self::repositoryMigrations(),
            ...self::LEGACY_MIGRATIONS,
        ];

        $migrations = array_values(array_unique($migrations));
        sort($migrations);

        return $migrations;
    }

    /** @return array<string, list<string>> */
    public static function legacyColumns(): array
    {
        return self::LEGACY_COLUMNS;
    }
}

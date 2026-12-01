-- Read-only parity checks for the MIG-07 v9.2 rehearsal.
-- Expected values mirror App\Services\Upgrade\LegacyV92Profile.
-- Run against the migrated koel_legacy database; every row must report ok.

SELECT 'users_total' AS check_name, '144' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) = 144, 'ok', 'FAIL') AS ok
FROM users;

SELECT 'role_admin' AS check_name, '1' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) = 1, 'ok', 'FAIL') AS ok
FROM model_has_roles assignments
JOIN roles role_row ON role_row.id = assignments.role_id
WHERE role_row.name = 'admin'
UNION ALL
SELECT 'role_manager', '29', CAST(COUNT(*) AS CHAR),
       IF(COUNT(*) = 29, 'ok', 'FAIL')
FROM model_has_roles assignments
JOIN roles role_row ON role_row.id = assignments.role_id
WHERE role_row.name = 'manager'
UNION ALL
SELECT 'role_user', '114', CAST(COUNT(*) AS CHAR),
       IF(COUNT(*) = 114, 'ok', 'FAIL')
FROM model_has_roles assignments
JOIN roles role_row ON role_row.id = assignments.role_id
WHERE role_row.name = 'user';

SELECT 'verified_total' AS check_name, '12' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) = 12, 'ok', 'FAIL') AS ok
FROM users
WHERE verified = 1
UNION ALL
SELECT 'verified_admin', '0', CAST(COUNT(*) AS CHAR),
       IF(COUNT(*) = 0, 'ok', 'FAIL')
FROM users user_account
JOIN model_has_roles assignments ON assignments.model_id = user_account.id
JOIN roles role_row ON role_row.id = assignments.role_id
WHERE role_row.name = 'admin' AND user_account.verified = 1;

SELECT 'songs_public' AS check_name, '243' AS expected,
       CAST(SUM(is_public = 1) AS CHAR) AS actual,
       IF(SUM(is_public = 1) = 243, 'ok', 'FAIL') AS ok
FROM songs
UNION ALL
SELECT 'songs_private', '9', CAST(SUM(is_public = 0) AS CHAR),
       IF(SUM(is_public = 0) = 9, 'ok', 'FAIL')
FROM songs;

SELECT 'radios_total' AS check_name, '3' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) = 3, 'ok', 'FAIL') AS ok
FROM radio_stations
UNION ALL
SELECT 'radios_public', '3', CAST(SUM(is_public = 1) AS CHAR),
       IF(SUM(is_public = 1) = 3, 'ok', 'FAIL')
FROM radio_stations;

SELECT 'podcasts_total' AS check_name, '3' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) = 3, 'ok', 'FAIL') AS ok
FROM podcasts
UNION ALL
SELECT 'podcasts_public', '3', CAST(SUM(is_public = 1) AS CHAR),
       IF(SUM(is_public = 1) = 3, 'ok', 'FAIL')
FROM podcasts;

SELECT 'settings_minimum' AS check_name, '8' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) >= 8, 'ok', 'FAIL') AS ok
FROM settings;

SELECT 'legacy_tables' AS check_name, '41' AS expected,
       CAST(COUNT(*) AS CHAR) AS actual,
       IF(COUNT(*) = 41, 'ok', 'FAIL') AS ok
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name IN (
    'agent_conversation_messages', 'agent_conversations', 'albums', 'artists',
    'audits', 'duplicate_uploads', 'embeds', 'failed_jobs', 'favorites',
    'folders', 'genre_song', 'genres', 'interactions', 'jobs', 'licenses',
    'manager_artist', 'migrations', 'model_has_permissions', 'model_has_roles',
    'organizations', 'password_resets', 'permissions', 'personal_access_tokens',
    'playlist_collaboration_tokens', 'playlist_folders',
    'playlist_playlist_folder', 'playlist_song', 'playlist_user', 'playlists',
    'podcast_user', 'podcasts', 'queue_states', 'radio_stations',
    'role_has_permissions', 'roles', 'settings', 'songs', 'themes', 'transcodes',
    'user_consent_logs', 'users'
  );

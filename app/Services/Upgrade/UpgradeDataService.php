<?php

namespace App\Services\Upgrade;

use App\Enums\Acl\Permission;
use App\Enums\Acl\Role;
use App\Exceptions\UpgradeDataException;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Services\ConsentService;
use App\Features\Auth\Values\LegalConfiguration;
use App\Models\Organization;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Uri;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

// @mago-ignore lint:too-many-methods,cyclomatic-complexity,kan-defect
class UpgradeDataService
{
    private const array GROWING_TABLES = [
        'consent_acceptances',
        'role_has_permissions',
        'settings',
    ];

    private const array CONSENT_DOCUMENTS = [
        'terms' => 'TERMS',
        'privacy' => 'PRIVACY',
    ];

    private const array IGNORED_CONSENT_TYPES = ['age_verification'];

    public function __construct(
        private readonly ConsentService $consentService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    // @mago-ignore lint:halstead
    public function upgrade(
        ?string $from,
        bool $dryRun,
        ?string $reportPath,
        string $profile = 'production',
        bool $preflight = false,
    ): array {
        $dryRun = $dryRun || $preflight;
        $report = $this->baseReport($dryRun, $reportPath, $profile, $preflight);
        $transactionOpen = false;

        try {
            $source = $this->inspectSource($from, $profile, $preflight);
            $report['sourceCounts'] = $this->sourceCounts();
            $report['invariants'] = $source['invariants'];

            if ($source['status'] === 'failed') {
                $report['errors'] = $source['errors'];

                return $report;
            }

            $report['source'] = $this->sourceReport($source);
            $report['tables'] = $this->tableReport($this->tableCounts(), null);

            if ($source['status'] === 'nothing_to_do') {
                $report['status'] = 'nothing_to_do';

                return $report;
            }

            if ($source['status'] === 'already_applied') {
                $report['status'] = 'already_applied';
                $report['marker'] = $this->markerReport($source['marker']);

                return $report;
            }

            $beforeTables = $this->tableCounts();
            $report['tables'] = $this->tableReport($beforeTables, null);

            if ($preflight) {
                $report['status'] = 'pass';

                return $report;
            }

            $beforeState = $this->stateSnapshot();
            $report['before'] = $beforeState;

            if ($dryRun) {
                $report['status'] = 'pass';
                $report['changes'] = $this->plan($source, $beforeTables);

                return $report;
            }

            throw_unless(
                $this->acquireLock(),
                UpgradeDataException::class,
                'Another zapar:upgrade-data run is in progress.',
            );

            try {
                $marker = $this->readMarker();

                if ($marker !== null) {
                    $report['status'] = 'already_applied';
                    $report['marker'] = $this->markerReport($marker);

                    return $report;
                }

                $transactionOpen = true;

                [$changes, $afterTables] = DB::transaction(function () use (
                    $source,
                    $beforeTables,
                    $beforeState,
                    $reportPath,
                ): array {
                    $changes = $this->apply($source);
                    $afterTables = $this->tableCounts();
                    $this->verify($beforeTables, $afterTables, $beforeState, $changes);
                    $this->writeMarker($source, $afterTables, $reportPath);

                    return [$changes, $afterTables];
                });
                $transactionOpen = false;

                $report['status'] = 'pass';
                $report['changes'] = $changes;
                $report['after'] = $this->stateSnapshot();
                $report['tables'] = $this->tableReport($beforeTables, $afterTables);
                $report['marker'] = $this->markerReport($this->readMarker());
            } finally {
                $this->releaseLock();
            }
        } catch (UpgradeDataException $exception) {
            $report['status'] = 'failed';
            $report['errors'][] = $exception->getMessage();
            $report['rolled_back'] = $transactionOpen;
        } catch (Throwable $exception) {
            $report['status'] = 'failed';
            $report['errors'][] = sprintf(
                'Unexpected failure while upgrading data; the transaction was rolled back (%s).',
                $exception::class,
            );
            $report['rolled_back'] = $transactionOpen;
        }

        return $report;
    }

    /**
     * @param array<string, mixed> $report
     */
    public function writeReport(array $report, ?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $resolved = str_starts_with($path, '/') ? $path : base_path($path);
        File::ensureDirectoryExists(dirname($resolved));
        File::put($resolved, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $resolved;
    }

    /**
     * @return array<string, mixed>
     */
    private function baseReport(bool $dryRun, ?string $reportPath, string $profile, bool $preflight): array
    {
        return [
            'status' => 'failed',
            'profile' => $profile,
            'preflight' => $preflight,
            'dry_run' => $dryRun,
            'generated_at' => CarbonImmutable::now()->toIso8601String(),
            'report_path' => $reportPath,
            'source' => null,
            'sourceCounts' => [],
            'invariants' => [],
            'marker' => ['present' => false],
            'tables' => [],
            'before' => null,
            'after' => null,
            'changes' => null,
            'errors' => [],
            'rolled_back' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    // @mago-ignore lint:halstead
    private function inspectSource(?string $from, string $profile, bool $preflight): array
    {
        $invariants = [];
        $errors = [];

        $hasMigrationsTable = Schema::hasTable('migrations');
        $invariants[] = self::invariant('migrations_table', $hasMigrationsTable);

        if (!$hasMigrationsTable) {
            return self::inspectionFailure($invariants, ['The migrations table is missing.']);
        }

        $applied = DB::table('migrations')->orderBy('id')->pluck('migration')->all();
        $unknown = array_values(array_diff($applied, LegacyV92Profile::knownMigrations()));
        $invariants[] = self::invariant('known_migrations', $unknown === []);

        if ($unknown !== []) {
            $errors[] = sprintf('Unknown applied migrations found; refusing to guess: %s', implode(', ', array_slice(
                $unknown,
                0,
                5,
            )));
        }

        $pending = array_values(array_diff(LegacyV92Profile::repositoryMigrations(), $applied));
        $schemaCurrent = $pending === [];
        $invariants[] = self::invariant('schema_current', $preflight || $schemaCurrent);

        if (!$preflight && !$schemaCurrent) {
            $errors[] = sprintf('The schema is not up to date. Run php artisan migrate --force first. Pending: %s', implode(', ', array_slice(
                $pending,
                0,
                5,
            )));
        }

        if ($errors !== []) {
            return self::inspectionFailure($invariants, $errors);
        }

        $legacyApplied = array_values(array_intersect($applied, LegacyV92Profile::LEGACY_MIGRATIONS));
        $markers = $this->legacyMarkers();

        if (!self::isLegacySource($markers)) {
            return [
                'status' => 'nothing_to_do',
                'version' => null,
                'applied' => count($applied),
                'legacy_applied' => count($legacyApplied),
                'unknown' => [],
                'markers' => $markers,
                'marker' => null,
                'invariants' => $invariants,
            ];
        }

        $invariants[] = self::invariant('legacy_markers', true);

        $version = $from === null ? LegacyV92Profile::SOURCE_VERSION : LegacyV92Profile::normalizeVersion($from);

        if ($version === null) {
            $invariants[] = self::invariant('source_version', false);

            return self::inspectionFailure($invariants, [sprintf('Unsupported source version "%s".', (string) $from)]);
        }

        $invariants[] = self::invariant('source_version', true);

        $legacyComplete = count($legacyApplied) === count(LegacyV92Profile::LEGACY_MIGRATIONS);
        $invariants[] = self::invariant('legacy_migrations', $legacyComplete);

        if (!$legacyComplete) {
            $errors[] = sprintf('The v9.2 migration set is incomplete. Missing: %s', implode(
                ', ',
                array_values(array_diff(LegacyV92Profile::LEGACY_MIGRATIONS, $legacyApplied)),
            ));
        }

        $missingTables = array_values(array_filter(
            LegacyV92Profile::REQUIRED_TABLES,
            static fn (string $table): bool => !Schema::hasTable($table),
        ));
        $invariants[] = self::invariant('required_tables', $missingTables === []);

        if ($missingTables !== []) {
            $errors[] = sprintf('The v9.2 schema is incomplete. Missing tables: %s', implode(', ', $missingTables));
        }

        if ($errors !== []) {
            return self::inspectionFailure($invariants, $errors);
        }

        $marker = $this->readMarker();

        if ($marker !== null) {
            return [
                'status' => 'already_applied',
                'version' => $version,
                'applied' => count($applied),
                'legacy_applied' => count($legacyApplied),
                'unknown' => [],
                'markers' => $markers,
                'marker' => $marker,
                'invariants' => $invariants,
            ];
        }

        $profileInspection = $profile === 'rehearsal'
            ? $this->rehearsalProfileInspection()
            : $this->productionProfileInspection();

        $invariants = [...$invariants, ...$profileInspection['invariants']];

        if ($profileInspection['errors'] !== []) {
            return self::inspectionFailure($invariants, $profileInspection['errors']);
        }

        return [
            'status' => 'ready',
            'version' => $version,
            'applied' => count($applied),
            'legacy_applied' => count($legacyApplied),
            'unknown' => [],
            'markers' => $markers,
            'marker' => null,
            'invariants' => $invariants,
        ];
    }

    /**
     * @param list<array{name: string, ok: bool}> $invariants
     * @param list<string> $errors
     *
     * @return array<string, mixed>
     */
    private static function inspectionFailure(array $invariants, array $errors): array
    {
        return [
            'status' => 'failed',
            'invariants' => $invariants,
            'errors' => $errors,
        ];
    }

    /**
     * @return array{name: string, ok: bool}
     */
    private static function invariant(string $name, bool $ok): array
    {
        return ['name' => $name, 'ok' => $ok];
    }

    /**
     * @return array{invariants: list<array{name: string, ok: bool}>, errors: list<string>}
     */
    private function rehearsalProfileInspection(): array
    {
        $errors = $this->expectedProfileErrors();

        if ($errors === []) {
            return ['invariants' => [self::invariant('rehearsal_profile', true)], 'errors' => []];
        }

        return [
            'invariants' => [self::invariant('rehearsal_profile', false)],
            'errors' => [
                'The source does not match the rehearsed v9.2 profile; refusing to continue: ' . implode(' ', $errors),
            ],
        ];
    }

    /**
     * @return array{invariants: list<array{name: string, ok: bool}>, errors: list<string>}
     */
    private function productionProfileInspection(): array
    {
        $checks = [
            'role_destinations' => $this->roleDestinationErrors(),
            'single_role_per_user' => $this->singleRolePerUserErrors(),
            'single_organization' => $this->singleOrganizationErrors(),
            'admin_owner_available' => $this->adminOwnerErrors(),
            'known_consent_types' => $this->consentTypeErrors(),
            'legal_settings' => $this->legalSettingsErrors(),
            'settings_minimum' => $this->settingsMinimumErrors(),
        ];

        $invariants = [];
        $errors = [];

        foreach ($checks as $name => $checkErrors) {
            $invariants[] = self::invariant($name, $checkErrors === []);
            $errors = [...$errors, ...$checkErrors];
        }

        return ['invariants' => $invariants, 'errors' => $errors];
    }

    /**
     * @return list<string>
     */
    private function roleDestinationErrors(): array
    {
        $errors = [];

        foreach (array_keys($this->roleSnapshot()['by_role']) as $role) {
            if (array_key_exists($role, LegacyV92Profile::ROLE_MAP)) {
                continue;
            }

            $errors[] = sprintf('Role "%s" has no destination in the current ACL; refusing to guess.', $role);
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function singleRolePerUserErrors(): array
    {
        $counts = DB::table('model_has_roles')
            ->select('model_id', DB::raw('count(*) as total'))
            ->groupBy('model_id')
            ->pluck('total', 'model_id');

        $userCount = DB::table('users')->count();
        $errors = [];

        if ($counts->count() !== $userCount) {
            $errors[] = sprintf(
                'Every user must keep exactly one role: %d users, %d users with a role.',
                $userCount,
                $counts->count(),
            );
        }

        $invalid = $counts->filter(static fn (int|string $total): bool => (int) $total !== 1);

        if ($invalid->isNotEmpty()) {
            $errors[] = 'At least one user ended with more than one role after the ACL remap.';
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function singleOrganizationErrors(): array
    {
        $count = DB::table('organizations')->count();

        return $count === 1 ? [] : [sprintf('Expected exactly one organization, found %d.', $count)];
    }

    /**
     * @return list<string>
     */
    private function adminOwnerErrors(): array
    {
        $hasAdmin = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', Role::ADMIN->value)
            ->exists();

        return $hasAdmin ? [] : ['No admin user was found to own the organization.'];
    }

    /**
     * @return list<string>
     */
    private function consentTypeErrors(): array
    {
        if (!Schema::hasTable('user_consent_logs')) {
            return [];
        }

        $types = DB::table('user_consent_logs')->distinct()->orderBy('consent_type')->pluck('consent_type')->all();
        $errors = [];

        foreach ($types as $type) {
            if (in_array($type, self::IGNORED_CONSENT_TYPES, true)) {
                continue;
            }

            if (array_key_exists($type, self::CONSENT_DOCUMENTS)) {
                continue;
            }

            $errors[] = sprintf('Unknown consent type "%s"; refusing to guess.', $type);
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function legalSettingsErrors(): array
    {
        if (!Schema::hasTable('user_consent_logs')) {
            return [];
        }

        $hasAcceptedLogs = DB::table('user_consent_logs')
            ->where('accepted', true)
            ->whereNotIn('consent_type', self::IGNORED_CONSENT_TYPES)
            ->exists();

        if (!$hasAcceptedLogs || $this->inspectedLegalConfiguration()->isConfigured()) {
            return [];
        }

        return ['Consent logs exist but the legal settings are not configured; refusing to guess a fingerprint.'];
    }

    /**
     * @return list<string>
     */
    private function settingsMinimumErrors(): array
    {
        $count = DB::table('settings')->count();

        if ($count >= LegacyV92Profile::EXPECTED_SETTINGS_MINIMUM) {
            return [];
        }

        return [sprintf(
            'settings: expected at least %d rows, found %d.',
            LegacyV92Profile::EXPECTED_SETTINGS_MINIMUM,
            $count,
        )];
    }

    /**
     * @return array<string, int>
     */
    private function sourceCounts(): array
    {
        $counts = [];

        foreach (array_keys(LegacyV92Profile::EXPECTED_TABLE_COUNTS) as $table) {
            $counts[$table] = Schema::hasTable($table) ? DB::table($table)->count() : 0;
        }

        return $counts;
    }

    /**
     * @return list<string>
     */
    private function expectedProfileErrors(): array
    {
        $errors = [];

        foreach (LegacyV92Profile::EXPECTED_TABLE_COUNTS as $table => $expected) {
            $actual = DB::table($table)->count();

            if ($actual !== $expected) {
                $errors[] = sprintf('%s: expected %d rows, found %d.', $table, $expected, $actual);
            }
        }

        $settings = DB::table('settings')->count();

        if ($settings < LegacyV92Profile::EXPECTED_SETTINGS_MINIMUM) {
            $errors[] = sprintf(
                'settings: expected at least %d rows, found %d.',
                LegacyV92Profile::EXPECTED_SETTINGS_MINIMUM,
                $settings,
            );
        }

        $roles = $this->roleSnapshot()['by_role'];

        foreach (LegacyV92Profile::EXPECTED_ROLE_COUNTS as $role => $expected) {
            $actual = $roles[$role] ?? 0;

            if ($actual !== $expected) {
                $errors[] = sprintf('role %s: expected %d assignments, found %d.', $role, $expected, $actual);
            }
        }

        foreach ($roles as $role => $count) {
            if (array_key_exists($role, LegacyV92Profile::EXPECTED_ROLE_COUNTS) || $count <= 0) {
                continue;
            }

            $errors[] = sprintf('role %s: unexpected %d assignments.', $role, $count);
        }

        $verification = $this->verificationSnapshot();

        if ($verification['total'] !== LegacyV92Profile::EXPECTED_VERIFIED_TOTAL) {
            $errors[] = sprintf(
                'verified users: expected %d, found %d.',
                LegacyV92Profile::EXPECTED_VERIFIED_TOTAL,
                $verification['total'],
            );
        }

        if ($verification['admin_verified'] !== 0) {
            $errors[] = 'the admin account must start unverified.';
        }

        foreach (LegacyV92Profile::EXPECTED_VERIFIED_BY_ROLE as $role => $expected) {
            $actual = $verification['by_source_role'][$role] ?? 0;

            if ($actual !== $expected) {
                $errors[] = sprintf('verified %s users: expected %d, found %d.', $role, $expected, $actual);
            }
        }

        $visibility = $this->visibilitySnapshot();

        foreach (LegacyV92Profile::EXPECTED_VISIBILITY as $key => $expected) {
            if (($visibility[$key] ?? null) === $expected) {
                continue;
            }

            $errors[] = sprintf('%s: expected %d, found %d.', $key, $expected, $visibility[$key] ?? 0);
        }

        return $errors;
    }

    /**
     * @return array<string, bool>
     */
    private function legacyMarkers(): array
    {
        $markers = [
            'users.verified' => Schema::hasColumn('users', 'verified'),
            'user_consent_logs' => Schema::hasTable('user_consent_logs'),
            'manager_artist' => Schema::hasTable('manager_artist'),
            'songs.uploaded_by_id' => Schema::hasColumn('songs', 'uploaded_by_id'),
            'songs.artist_user_id' => Schema::hasColumn('songs', 'artist_user_id'),
            'songs.cover' => Schema::hasColumn('songs', 'cover'),
            'radio_stations.stream_host' => Schema::hasColumn('radio_stations', 'stream_host'),
            'podcasts.is_public' => Schema::hasColumn('podcasts', 'is_public'),
        ];

        if (Schema::hasTable('users')) {
            foreach (['terms_accepted_at', 'privacy_accepted_at', 'age_verified_at'] as $column) {
                $markers['users.' . $column] = Schema::hasColumn('users', $column);
            }
        }

        return $markers;
    }

    /**
     * @param array<string, bool> $markers
     */
    private static function isLegacySource(array $markers): bool
    {
        return (
            ($markers['users.verified'] ?? false)
            && ($markers['user_consent_logs'] ?? false)
            && ($markers['songs.uploaded_by_id'] ?? false)
            && ($markers['radio_stations.stream_host'] ?? false)
        );
    }

    /**
     * @param array<string, mixed> $source
     *
     * @return array<string, mixed>
     */
    private function sourceReport(array $source): array
    {
        return [
            'version' => $source['version'],
            'applied_migrations' => $source['applied'],
            'legacy_migrations' => $source['legacy_applied'],
            'known_legacy_migrations' => count(LegacyV92Profile::LEGACY_MIGRATIONS),
            'unknown_migrations' => $source['unknown'],
            'markers' => $source['markers'],
        ];
    }

    /**
     * @param array<string, mixed> $source
     *
     * @return array<string, mixed>
     */
    private function apply(array $source): array
    {
        $roles = $this->mapRoles();
        $users = $this->mapUsers();
        $ownership = $this->mapSongOwnership();
        $radioOrigins = $this->mapRadioOrigins();
        $settings = $this->mapSettings();
        $consent = $this->mapConsent();
        $organization = $this->ensureOrganizationOwner();

        return [
            'source_version' => $source['version'],
            'roles' => $roles,
            'users' => $users,
            'content' => [
                'songs_owner_mapped' => $ownership,
                'radio_origins_mapped' => $radioOrigins,
            ],
            'settings' => $settings,
            'consent' => $consent,
            'organization_owner_set' => $organization,
        ];
    }

    /**
     * @param array<string, mixed> $source
     * @param array<string, int> $beforeTables
     *
     * @return array<string, mixed>
     */
    private function plan(array $source, array $beforeTables): array
    {
        $legalConfiguration = $this->plannedLegalConfiguration();
        $this->assertConsentIsMigratable($legalConfiguration);

        $roles = $this->roleSnapshot();
        $targetCounts = [];

        foreach ($roles['by_role'] as $role => $count) {
            $target = LegacyV92Profile::ROLE_MAP[$role] ?? null;

            if ($target === null) {
                continue;
            }

            $targetCounts[$target] = ($targetCounts[$target] ?? 0) + $count;
        }

        $settings = $this->settingsSnapshot();
        $mappableSettings = array_values(array_intersect($settings['keys'], LegacyV92Profile::LEGACY_SETTINGS));

        return [
            'source_version' => $source['version'],
            'roles' => [
                'source' => $roles['by_role'],
                'target' => $targetCounts,
                'assignments' => $roles['assignments'],
            ],
            'users' => [
                'invited_by_nulled' => DB::table('users')->whereNotNull('invited_by_id')->count(),
                'invitation_accepted_at_backfilled' => DB::table('users')->whereNull('invitation_accepted_at')->count(),
                'passwords_emptied' => $this->passwordSnapshot()['empty'],
                'verified' => $this->verificationSnapshot(),
            ],
            'content' => [
                'songs_owner_mapped' => DB::table('songs')
                    ->whereNull('owner_id')
                    ->whereNotNull('uploaded_by_id')
                    ->count(),
                'radio_origins_mapped' => DB::table('radio_stations')->whereNotNull('stream_host')->count(),
                'local_songs' => $this->mediaSnapshot()['local_paths'],
                'remote_episodes' => $this->mediaSnapshot()['remote_episodes'],
            ],
            'settings' => [
                'source_keys' => $settings['keys'],
                'mapped_keys' => $mappableSettings,
                'unknown_keys' => $settings['unknown_keys'],
            ],
            'consent' => [
                'logs' => $this->consentSnapshot()['logs'],
                'accepted_logs' => $this->consentSnapshot()['accepted_logs'],
                'existing_acceptances' => $this->consentSnapshot()['acceptances'],
                'would_insert' => $this->consentRowsToInsertCount($legalConfiguration),
            ],
            'organization_owner_set' => DB::table('organizations')->whereNull('owner_id')->exists(),
            'tables' => $beforeTables,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRoles(): array
    {
        $roles = DB::table('roles')->get(['id', 'name'])->keyBy('id');
        $assignments = DB::table('model_has_roles')->get(['role_id', 'model_type', 'model_id']);
        $roleIds = $this->ensureCanonicalRolesAndPermissions();

        $sourceCounts = [];
        $targetCounts = [];
        $mapped = [];
        $legacyAssignments = [];

        foreach ($assignments as $assignment) {
            $roleName = $roles->get($assignment->role_id)?->name;

            throw_if(
                !is_string($roleName),
                UpgradeDataException::class,
                sprintf('An assignment references unknown role id %s.', $assignment->role_id),
            );

            $targetName = LegacyV92Profile::ROLE_MAP[$roleName] ?? null;

            throw_if(
                $targetName === null,
                UpgradeDataException::class,
                sprintf('Role "%s" has no destination in the current ACL; refusing to guess.', $roleName),
            );

            $sourceCounts[$roleName] = ($sourceCounts[$roleName] ?? 0) + 1;
            $targetCounts[$targetName] = ($targetCounts[$targetName] ?? 0) + 1;

            if ($targetName === $roleName) {
                continue;
            }

            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roleIds[$targetName],
                'model_type' => $assignment->model_type,
                'model_id' => $assignment->model_id,
            ]);

            $legacyAssignments[] = $assignment;
            $mapped[$roleName] = ($mapped[$roleName] ?? 0) + 1;
        }

        foreach ($legacyAssignments as $assignment) {
            DB::table('model_has_roles')
                ->where('role_id', $assignment->role_id)
                ->where('model_type', $assignment->model_type)
                ->where('model_id', $assignment->model_id)
                ->delete();
        }

        $this->assertSingleRolePerUser();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        ksort($sourceCounts);
        ksort($targetCounts);

        return [
            'source' => $sourceCounts,
            'target' => $targetCounts,
            'mapped' => $mapped,
            'extra_permissions' => $this->extraPermissions(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function ensureCanonicalRolesAndPermissions(): array
    {
        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value, 'api');
        }

        $roleIds = [];

        foreach ([Role::ADMIN, Role::MANAGER, Role::USER] as $role) {
            $roleIds[$role->value] = RoleModel::findOrCreate($role->value, 'api')->id;
        }

        $allPermissions = array_map(
            static fn (Permission $permission): string => $permission->value,
            Permission::cases(),
        );
        $managementPermissions = [
            Permission::MANAGE_USERS->value,
            Permission::MANAGE_SONGS->value,
            Permission::MANAGE_RADIO_STATIONS->value,
            Permission::MANAGE_PODCASTS->value,
        ];

        RoleModel::findOrCreate(Role::ADMIN->value, 'api')->givePermissionTo($allPermissions);
        RoleModel::findOrCreate(Role::MANAGER->value, 'api')->givePermissionTo($managementPermissions);
        RoleModel::findOrCreate(Role::USER->value, 'api')->givePermissionTo($managementPermissions);

        return $roleIds;
    }

    private function assertSingleRolePerUser(): void
    {
        $errors = $this->singleRolePerUserErrors();

        throw_if($errors !== [], UpgradeDataException::class, implode(' ', $errors));
    }

    /**
     * Column-to-column assignments have no query-builder equivalent; the SQL is the same on
     * MySQL, SQLite and PostgreSQL.
     *
     * @return array<string, mixed>
     */
    private function mapUsers(): array
    {
        $invitedByNulled = DB::table('users')->whereNotNull('invited_by_id')->update(['invited_by_id' => null]);
        $acceptedBackfilled = DB::table('users')
            ->whereNull('invitation_accepted_at')
            ->update(['invitation_accepted_at' => DB::raw('created_at')]);

        if (Schema::hasColumn('users', 'invited_by')) {
            $invitedByNulled += DB::table('users')->whereNotNull('invited_by')->update(['invited_by' => null]);
        }

        if (Schema::hasColumn('users', 'accepted_at')) {
            $acceptedBackfilled += DB::table('users')
                ->whereNull('accepted_at')
                ->update(['accepted_at' => DB::raw('created_at')]);
        }

        $restored = 0;

        if (Schema::hasColumn('users', 'deleted_at')) {
            $restored = DB::table('users')->whereNotNull('deleted_at')->update(['deleted_at' => null]);
        }

        $emptiedPasswords = DB::table('users')->where('password', '')->update(['password' => null]);
        $legacyAnonymous = DB::table('users')->where('email', 'like', '%@anonymous.koel.dev')->count();

        return [
            'invited_by_nulled' => $invitedByNulled,
            'invitation_accepted_at_backfilled' => $acceptedBackfilled,
            'soft_deleted_restored' => $restored,
            'passwords_nulled' => $emptiedPasswords,
            'legacy_anonymous_preserved' => $legacyAnonymous,
        ];
    }

    /**
     * Column-to-column assignment, portable across MySQL, SQLite and PostgreSQL.
     */
    private function mapSongOwnership(): int
    {
        if (!Schema::hasColumn('songs', 'uploaded_by_id')) {
            return 0;
        }

        return DB::table('songs')
            ->whereNull('owner_id')
            ->whereNotNull('uploaded_by_id')
            ->update(['owner_id' => DB::raw('uploaded_by_id')]);
    }

    private function mapRadioOrigins(): int
    {
        if (
            !Schema::hasColumn('radio_stations', 'stream_host')
            || !Schema::hasColumn('radio_stations', 'stream_origins')
        ) {
            return 0;
        }

        $updated = 0;

        DB::table('radio_stations')
            ->select(['id', 'url', 'stream_host', 'stream_origins'])
            ->orderBy('id')
            ->each(static function (object $station) use (&$updated): void {
                $origins = self::decodeJsonArray($station->stream_origins);
                $origin = self::originOf($station->stream_host) ?? self::originOf($station->url);

                if ($origin === null || in_array($origin, $origins, true)) {
                    return;
                }

                $origins[] = $origin;

                DB::table('radio_stations')
                    ->where('id', $station->id)
                    ->update(['stream_origins' => json_encode($origins, JSON_THROW_ON_ERROR)]);

                $updated++;
            });

        return $updated;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSettings(): array
    {
        $organization = Organization::default();
        $this->moveBrandingToTheDefaultOrganization($organization);

        $mapped = [];
        $unknown = [];
        $legal = ['terms_url' => null, 'privacy_url' => null];

        $termsUrl = Setting::get('terms_url');
        $privacyUrl = Setting::get('privacy_url');

        if (is_string($termsUrl) && $termsUrl !== '') {
            $legal['terms_url'] = $termsUrl;
            $this->writeSettingIfMissing('legal_terms_url', $termsUrl);
            $mapped[] = 'legal_terms_url';
        }

        if (is_string($privacyUrl) && $privacyUrl !== '') {
            $legal['privacy_url'] = $privacyUrl;
            $this->writeSettingIfMissing('legal_privacy_url', $privacyUrl);
            $mapped[] = 'legal_privacy_url';
        }

        $embeddedPages = Setting::get('google_doc_pages');

        if (is_array($embeddedPages) && $embeddedPages !== [] && Setting::get('embedded_pages') === null) {
            $pages = [];

            foreach ($embeddedPages as $page) {
                if (!is_array($page)) {
                    continue;
                }

                $title = $page['title'] ?? null;
                $slug = $page['slug'] ?? null;

                if (!is_string($title) || !is_string($slug) || $title === '' || $slug === '') {
                    continue;
                }

                $pages[] = [
                    'title' => $title,
                    'slug' => $slug,
                    'embed_url' => is_string($page['embed_url'] ?? null) ? $page['embed_url'] : null,
                    'back_url' => is_string($page['default_back_url'] ?? null) ? $page['default_back_url'] : null,
                ];
            }

            if ($pages !== []) {
                Setting::set('embedded_pages', ['pages' => $pages]);
                $mapped[] = 'embedded_pages';
            }
        }

        $welcomeMessage = Setting::get('welcome_message');
        $welcomeVariables = Setting::get('welcome_message_variables');

        if (is_string($welcomeMessage) || is_array($welcomeMessage) && is_string($welcomeMessage['body'] ?? null)) {
            $body = is_string($welcomeMessage) ? $welcomeMessage : $welcomeMessage['body'];
            $variables = $this->normalizeWelcomeVariables($welcomeVariables);

            if (is_string($welcomeMessage)) {
                $this->writeSettingIfMissing('legacy.welcome_message', $welcomeMessage);
            }

            Setting::set('welcome_message', ['body' => $body, 'variables' => $variables]);
            $mapped[] = 'welcome_message';
        }

        $this->mapOpenGraphDescription($organization, $mapped);
        $this->preserveUnknownSettings($unknown, $mapped);

        return [
            'mapped' => array_values(array_unique($mapped)),
            'unknown' => $unknown,
            'legal' => $legal,
        ];
    }

    private function moveBrandingToTheDefaultOrganization(Organization $organization): void
    {
        $hasOrganizationBranding = DB::table('settings')
            ->where('organization_id', $organization->id)
            ->where('key', 'branding')
            ->exists();

        if ($hasOrganizationBranding) {
            return;
        }

        DB::table('settings')
            ->whereNull('organization_id')
            ->where('key', 'branding')
            ->update(['organization_id' => $organization->id]);
    }

    private function mapOpenGraphDescription(Organization $organization, array &$mapped): void
    {
        $openGraph = Setting::get('opengraph');

        if (!is_array($openGraph) || !is_string($openGraph['description'] ?? null)) {
            return;
        }

        $branding = Setting::get('branding', $organization);

        if (!is_array($branding)) {
            $branding = [];
        }

        if (is_string($branding['description'] ?? null) && $branding['description'] !== '') {
            return;
        }

        $branding['description'] = $openGraph['description'];
        Setting::set('branding', $branding, $organization);
        $mapped[] = 'branding.description';
    }

    /**
     * @param list<string> $unknown
     * @param list<string> $mapped
     */
    private function preserveUnknownSettings(array &$unknown, array &$mapped): void
    {
        $known = [
            ...LegacyV92Profile::LEGACY_SETTINGS,
            'embedded_pages',
            'legal_terms_url',
            'legal_privacy_url',
            'legal_terms_text',
            'legal_privacy_text',
            'legal_version',
            'ai',
            'promo_banners',
            'remove_plus',
            'youtube_api_key',
            LegacyV92Profile::MARKER_KEY,
            LegacyV92Profile::LOCK_KEY,
        ];

        /** @var list<string> $keys */
        $keys = DB::table('settings')->orderBy('key')->pluck('key')->all();

        foreach ($keys as $key) {
            if (in_array($key, $known, true) || str_starts_with($key, 'legacy.')) {
                continue;
            }

            $unknown[] = $key;
            $this->writeSettingIfMissing('legacy.' . $key, Setting::get($key));
            $mapped[] = 'legacy.' . $key;
        }
    }

    private function writeSettingIfMissing(string $key, mixed $value): void
    {
        if ($value === null || Setting::get($key) !== null) {
            return;
        }

        Setting::set($key, $value);
    }

    /**
     * @return list<array{name: string, url: ?string}>
     */
    private function normalizeWelcomeVariables(mixed $variables): array
    {
        if (!is_array($variables)) {
            return [];
        }

        $normalized = [];

        foreach ($variables as $variable) {
            if (!is_array($variable)) {
                continue;
            }

            $name = $variable['name'] ?? null;

            if (!is_string($name) || $name === '') {
                continue;
            }

            $normalized[] = [
                'name' => $name,
                'url' => is_string($variable['url'] ?? null) ? $variable['url'] : null,
            ];
        }

        return $normalized;
    }

    private function plannedLegalConfiguration(): LegalConfiguration
    {
        return $this->inspectedLegalConfiguration();
    }

    private function inspectedLegalConfiguration(): LegalConfiguration
    {
        if (!Schema::hasColumn('settings', 'organization_id')) {
            return self::legacyLegalConfiguration();
        }

        $termsUrl = Setting::get('legal_terms_url') ?? Setting::get('terms_url');
        $privacyUrl = Setting::get('legal_privacy_url') ?? Setting::get('privacy_url');
        $version = Setting::get('legal_version');

        return LegalConfiguration::make(
            termsUrl: is_string($termsUrl) ? $termsUrl : null,
            privacyUrl: is_string($privacyUrl) ? $privacyUrl : null,
            termsText: self::stringSetting('legal_terms_text'),
            privacyText: self::stringSetting('legal_privacy_text'),
            version: is_string($version) ? $version : null,
        );
    }

    private static function legacyLegalConfiguration(): LegalConfiguration
    {
        return LegalConfiguration::make(
            termsUrl: self::legacyStringSetting('terms_url'),
            privacyUrl: self::legacyStringSetting('privacy_url'),
        );
    }

    private static function legacyStringSetting(string $key): ?string
    {
        $value = DB::table('settings')->where('key', $key)->value('value');

        if (!is_string($value) || $value === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_string($decoded) ? $decoded : $value;
    }

    private static function stringSetting(string $key): ?string
    {
        $value = Setting::get($key);

        return is_string($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapConsent(): array
    {
        if (!Schema::hasTable('user_consent_logs')) {
            return [
                'logs' => 0,
                'accepted_logs' => 0,
                'inserted' => 0,
                'skipped' => 0,
                'already_present' => 0,
            ];
        }

        $logs = DB::table('user_consent_logs')
            ->whereNotIn('consent_type', self::IGNORED_CONSENT_TYPES)
            ->orderBy('id')
            ->get([
                'id',
                'user_id',
                'consent_type',
                'version',
                'accepted',
                'created_at',
                'updated_at',
            ]);

        $acceptedLogs = $logs->filter(static fn (object $log): bool => (bool) $log->accepted)->count();

        if ($logs->isEmpty() || $acceptedLogs === 0) {
            return [
                'logs' => $logs->count(),
                'accepted_logs' => $acceptedLogs,
                'inserted' => 0,
                'skipped' => $logs->count(),
                'already_present' => 0,
            ];
        }

        $configuration = $this->consentService->configuration();

        throw_unless(
            $configuration->isConfigured(),
            UpgradeDataException::class,
            'Consent logs exist but the legal settings are not configured; refusing to guess a fingerprint.',
        );

        $fingerprint = $configuration->fingerprint();
        $users = DB::table('users')->get(['id', 'email', 'sso_provider', 'invitation_token', 'invited_by_id'])->keyBy(
            'id',
        );
        $existing = $this->existingConsentKeys();
        $rows = [];
        $inserted = 0;
        $skipped = 0;
        $alreadyPresent = 0;

        foreach ($logs as $log) {
            if (!$log->accepted) {
                $skipped++;
                continue;
            }

            $document = self::CONSENT_DOCUMENTS[$log->consent_type] ?? null;

            throw_if(
                $document === null,
                UpgradeDataException::class,
                sprintf('Unknown consent type "%s"; refusing to guess.', $log->consent_type),
            );

            $user = $users->get($log->user_id);

            throw_if(
                $user === null,
                UpgradeDataException::class,
                sprintf('Consent log %s references a user that no longer exists.', $log->id),
            );

            $acceptedAt = self::timestamp($log->created_at ?? $log->updated_at);
            $key = self::consentKey($log->user_id, $document, $acceptedAt, $fingerprint);

            if (isset($existing[$key])) {
                $alreadyPresent++;
                continue;
            }

            $rows[] = [
                'user_id' => $log->user_id,
                'document' => $document,
                'version' => is_string($log->version) ? $log->version : null,
                'fingerprint' => $fingerprint,
                'source' => self::consentSource($user),
                'accepted_at' => $acceptedAt,
            ];

            $existing[$key] = true;
            $inserted++;
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('consent_acceptances')->insert($chunk);
        }

        return [
            'logs' => $logs->count(),
            'accepted_logs' => $acceptedLogs,
            'inserted' => $inserted,
            'skipped' => $skipped,
            'already_present' => $alreadyPresent,
        ];
    }

    private function assertConsentIsMigratable(?LegalConfiguration $configuration = null): void
    {
        if (!Schema::hasTable('user_consent_logs')) {
            return;
        }

        $logs = DB::table('user_consent_logs')
            ->where('accepted', true)
            ->whereNotIn('consent_type', self::IGNORED_CONSENT_TYPES)
            ->orderBy('id')
            ->get(['id', 'user_id', 'consent_type', 'created_at', 'updated_at']);

        if ($logs->isEmpty()) {
            return;
        }

        $configuration ??= $this->consentService->configuration();

        throw_unless(
            $configuration->isConfigured(),
            UpgradeDataException::class,
            'Consent logs exist but the legal settings are not configured; refusing to guess a fingerprint.',
        );

        $userIds = DB::table('users')->pluck('id')->all();

        foreach ($logs as $log) {
            throw_if(
                !isset(self::CONSENT_DOCUMENTS[$log->consent_type]),
                UpgradeDataException::class,
                sprintf('Unknown consent type "%s"; refusing to guess.', $log->consent_type),
            );

            throw_unless(
                in_array($log->user_id, $userIds, true),
                UpgradeDataException::class,
                sprintf('Consent log %s references a user that no longer exists.', $log->id),
            );
        }
    }

    /**
     * @return array<string, true>
     */
    private function existingConsentKeys(): array
    {
        if (!Schema::hasTable('consent_acceptances')) {
            return [];
        }

        $keys = [];

        DB::table('consent_acceptances')
            ->select(['user_id', 'document', 'accepted_at', 'fingerprint'])
            ->orderBy('id')
            ->each(static function (object $acceptance) use (&$keys): void {
                $keys[self::consentKey(
                    $acceptance->user_id,
                    $acceptance->document,
                    self::timestamp($acceptance->accepted_at),
                    $acceptance->fingerprint,
                )] = true;
            });

        return $keys;
    }

    private function consentRowsToInsertCount(?LegalConfiguration $configuration = null): int
    {
        if (!Schema::hasTable('user_consent_logs')) {
            return 0;
        }

        $configuration ??= $this->consentService->configuration();

        if (!$configuration->isConfigured()) {
            return DB::table('user_consent_logs')->where('accepted', true)->count();
        }

        $existing = $this->existingConsentKeys();
        $fingerprint = $configuration->fingerprint();
        $count = 0;

        DB::table('user_consent_logs')
            ->where('accepted', true)
            ->whereNotIn('consent_type', self::IGNORED_CONSENT_TYPES)
            ->orderBy('id')
            ->each(static function (object $log) use (&$count, $existing, $fingerprint): void {
                $document = self::CONSENT_DOCUMENTS[$log->consent_type] ?? null;

                if ($document === null) {
                    return;
                }

                $acceptedAt = self::timestamp($log->created_at ?? $log->updated_at);

                if (!isset($existing[self::consentKey($log->user_id, $document, $acceptedAt, $fingerprint)])) {
                    $count++;
                }
            });

        return $count;
    }

    private function ensureOrganizationOwner(): bool
    {
        $organizations = DB::table('organizations')->get(['id', 'owner_id']);

        throw_unless(
            $organizations->count() === 1,
            UpgradeDataException::class,
            sprintf('Expected exactly one organization, found %d.', $organizations->count()),
        );

        $organization = $organizations->first();

        if ($organization->owner_id !== null) {
            return false;
        }

        $adminId = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', Role::ADMIN->value)
            ->value('model_has_roles.model_id');

        throw_if($adminId === null, UpgradeDataException::class, 'No admin user was found to own the organization.');

        DB::table('organizations')->where('id', $organization->id)->update(['owner_id' => $adminId]);

        return true;
    }

    /**
     * @param array<string, int> $before
     * @param array<string, int> $after
     * @param array<string, mixed> $beforeState
     * @param array<string, mixed> $changes
     */
    private function verify(array $before, array $after, array $beforeState, array $changes): void
    {
        $errors = [];

        foreach (LegacyV92Profile::REQUIRED_TABLES as $table) {
            if (!array_key_exists($table, $after)) {
                $errors[] = sprintf('Table %s disappeared.', $table);
                continue;
            }

            if ($after[$table] < $before[$table]) {
                $errors[] = sprintf('Table %s lost rows (%d -> %d).', $table, $before[$table], $after[$table]);
            }

            if (!in_array($table, self::GROWING_TABLES, true) && $after[$table] !== $before[$table]) {
                $errors[] = sprintf(
                    'Table %s changed unexpectedly (%d -> %d).',
                    $table,
                    $before[$table],
                    $after[$table],
                );
            }
        }

        $afterState = $this->stateSnapshot();
        $errors = [...$errors, ...$this->roleVerificationErrors($beforeState, $afterState, $changes)];
        $errors = [...$errors, ...$this->visibilityVerificationErrors($beforeState, $afterState)];
        $errors = [...$errors, ...$this->countVerificationErrors($beforeState, $afterState)];
        $errors = [...$errors, ...$this->consentVerificationErrors($afterState)];
        $errors = [...$errors, ...$this->settingsVerificationErrors($beforeState, $afterState)];

        if ($afterState['passwords']['empty'] !== 0) {
            $errors[] = sprintf('%d users still have an empty password.', $afterState['passwords']['empty']);
        }

        if (($afterState['organization']['owner_set'] ?? false) !== true) {
            $errors[] = 'The organization owner was not set.';
        }

        if ($beforeState['legacy'] !== $afterState['legacy']) {
            $errors[] = 'A legacy archive object changed during the upgrade.';
        }

        if ($afterState['verification']['total'] !== $beforeState['verification']['total']) {
            $errors[] = sprintf(
                'The verified-user count changed (%d -> %d).',
                $beforeState['verification']['total'],
                $afterState['verification']['total'],
            );
        }

        if ($afterState['verification']['admin_verified'] !== $beforeState['verification']['admin_verified']) {
            $errors[] = 'The admin verification flag changed.';
        }

        throw_if($errors !== [], UpgradeDataException::class, implode(' ', $errors));
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param array<string, mixed> $changes
     *
     * @return list<string>
     */
    private function roleVerificationErrors(array $before, array $after, array $changes): array
    {
        $errors = [];
        $target = [];

        foreach ($before['roles']['by_role'] as $role => $count) {
            $mapped = LegacyV92Profile::ROLE_MAP[$role] ?? null;

            if ($mapped === null) {
                $errors[] = sprintf('Role "%s" has no destination.', $role);
                continue;
            }

            $target[$mapped] = ($target[$mapped] ?? 0) + $count;
        }

        ksort($target);

        if ($after['roles']['by_role'] !== $target) {
            $errors[] = 'The destination role counts do not match the mapped source roles.';
        }

        if (($after['roles']['users_without_role'] ?? 0) !== 0) {
            $errors[] = 'At least one user lost their role.';
        }

        foreach (['moderator', 'artist'] as $legacyRole) {
            if (($after['roles']['by_role'][$legacyRole] ?? 0) === 0) {
                continue;
            }

            $errors[] = sprintf('The legacy role "%s" is still assigned.', $legacyRole);
        }

        if (($changes['roles']['target'] ?? []) !== $target) {
            $errors[] = 'The role remap did not report the expected destination counts.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     *
     * @return list<string>
     */
    private function visibilityVerificationErrors(array $before, array $after): array
    {
        $errors = [];

        foreach ([
            'songs_public',
            'songs_private',
            'radios_public',
            'radios_total',
            'podcasts_public',
            'podcasts_total',
        ] as $key) {
            if (($before['visibility'][$key] ?? null) === ($after['visibility'][$key] ?? null)) {
                continue;
            }

            $errors[] = sprintf('Visibility count "%s" changed.', $key);
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     *
     * @return list<string>
     */
    private function countVerificationErrors(array $before, array $after): array
    {
        $errors = [];

        foreach ([
            'favorites',
            'interactions',
            'genre_song',
            'podcast_user',
            'queue_states',
            'albums',
            'artists',
            'playlists',
        ] as $key) {
            if (($before['interactions'][$key] ?? null) === ($after['interactions'][$key] ?? null)) {
                continue;
            }

            $errors[] = sprintf('Interaction count "%s" changed.', $key);
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $after
     *
     * @return list<string>
     */
    private function consentVerificationErrors(array $after): array
    {
        if (!Schema::hasTable('user_consent_logs')) {
            return [];
        }

        $accepted = DB::table('user_consent_logs')
            ->where('accepted', true)
            ->whereNotIn('consent_type', self::IGNORED_CONSENT_TYPES)
            ->count();

        if ($accepted === 0) {
            return [];
        }

        $existing = $this->existingConsentKeys();
        $fingerprint = $this->consentService->configuration()->fingerprint();
        $missing = 0;

        DB::table('user_consent_logs')
            ->where('accepted', true)
            ->whereNotIn('consent_type', self::IGNORED_CONSENT_TYPES)
            ->orderBy('id')
            ->each(static function (object $log) use (&$missing, $existing, $fingerprint): void {
                $document = self::CONSENT_DOCUMENTS[$log->consent_type] ?? null;

                if ($document === null) {
                    $missing++;
                    return;
                }

                $acceptedAt = self::timestamp($log->created_at ?? $log->updated_at);

                if (!isset($existing[self::consentKey($log->user_id, $document, $acceptedAt, $fingerprint)])) {
                    $missing++;
                }
            });

        return $missing === 0 ? [] : [sprintf('%d accepted consent logs have no consent_acceptances row.', $missing)];
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     *
     * @return list<string>
     */
    private function settingsVerificationErrors(array $before, array $after): array
    {
        $errors = [];
        $sourceKeys = $before['settings']['keys'];

        foreach (['terms_url' => 'legal_terms_url', 'privacy_url' => 'legal_privacy_url'] as $source => $target) {
            if (!in_array($source, $sourceKeys, true) || in_array($target, $after['settings']['keys'], true)) {
                continue;
            }

            $errors[] = sprintf('Setting "%s" was not mapped to "%s".', $source, $target);
        }

        if (
            in_array('google_doc_pages', $sourceKeys, true)
            && !in_array('embedded_pages', $after['settings']['keys'], true)
        ) {
            $errors[] = 'Setting "google_doc_pages" was not mapped to "embedded_pages".';
        }

        return $errors;
    }

    /**
     * @return array<string, int>
     */
    private function tableCounts(): array
    {
        $counts = [];

        foreach (LegacyV92Profile::REQUIRED_TABLES as $table) {
            $counts[$table] = Schema::hasTable($table) ? DB::table($table)->count() : 0;
        }

        return $counts;
    }

    /**
     * @param array<string, int> $before
     * @param array<string, int>|null $after
     *
     * @return array<string, array{before: int, after: ?int, delta: ?int, verdict: string}>
     */
    private function tableReport(array $before, ?array $after): array
    {
        $report = [];

        foreach ($before as $table => $count) {
            $afterCount = $after[$table] ?? null;

            $verdict = match (true) {
                $afterCount === null => 'pending',
                $afterCount < $count => 'failed',
                default => 'ok',
            };

            $report[$table] = [
                'before' => $count,
                'after' => $afterCount,
                'delta' => $afterCount === null ? null : $afterCount - $count,
                'verdict' => $verdict,
            ];
        }

        return $report;
    }

    /**
     * @return array<string, mixed>
     */
    private function stateSnapshot(): array
    {
        return [
            'roles' => $this->roleSnapshot(),
            'verification' => $this->verificationSnapshot(),
            'visibility' => $this->visibilitySnapshot(),
            'interactions' => $this->interactionSnapshot(),
            'consent' => $this->consentSnapshot(),
            'passwords' => $this->passwordSnapshot(),
            'settings' => $this->settingsSnapshot(),
            'media' => $this->mediaSnapshot(),
            'legacy' => $this->legacySnapshot(),
            'organization' => ['owner_set' => DB::table('organizations')->whereNotNull('owner_id')->exists()],
        ];
    }

    /**
     * @return array{by_role: array<string, int>, assignments: int, users_without_role: int}
     */
    private function roleSnapshot(): array
    {
        $roles = DB::table('roles')->pluck('name', 'id');
        $counts = [];

        foreach (DB::table('model_has_roles')->get(['role_id']) as $assignment) {
            $name = $roles[$assignment->role_id] ?? 'unknown';
            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }

        ksort($counts);

        $usersWithoutRole = DB::table('users')
            ->whereNotIn('id', static function ($query): void {
                $query->select('model_id')->from('model_has_roles');
            })
            ->count();

        return [
            'by_role' => $counts,
            'assignments' => DB::table('model_has_roles')->count(),
            'users_without_role' => $usersWithoutRole,
        ];
    }

    /**
     * @return array{total: int, by_source_role: array<string, int>, admin_verified: int}
     */
    private function verificationSnapshot(): array
    {
        $byRole = [];

        DB::table('users')
            ->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('users.verified', true)
            ->select('roles.name', DB::raw('count(*) as total'))
            ->groupBy('roles.name')
            ->orderBy('roles.name')
            ->each(static function (object $row) use (&$byRole): void {
                $byRole[$row->name] = (int) $row->total;
            });

        ksort($byRole);

        $adminVerified = DB::table('users')
            ->join('model_has_roles', 'model_has_roles.model_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', Role::ADMIN->value)
            ->where('users.verified', true)
            ->count();

        return [
            'total' => DB::table('users')->where('verified', true)->count(),
            'by_source_role' => $byRole,
            'admin_verified' => $adminVerified,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function visibilitySnapshot(): array
    {
        $songsPublic = DB::table('songs')->where('is_public', true)->count();

        return [
            'songs_public' => $songsPublic,
            'songs_private' => DB::table('songs')->count() - $songsPublic,
            'radios_public' => DB::table('radio_stations')->where('is_public', true)->count(),
            'radios_total' => DB::table('radio_stations')->count(),
            'podcasts_public' => Schema::hasColumn('podcasts', 'is_public')
                ? DB::table('podcasts')->where('is_public', true)->count()
                : 0,
            'podcasts_total' => DB::table('podcasts')->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function interactionSnapshot(): array
    {
        return [
            'favorites' => DB::table('favorites')->count(),
            'interactions' => DB::table('interactions')->count(),
            'genre_song' => DB::table('genre_song')->count(),
            'podcast_user' => DB::table('podcast_user')->count(),
            'queue_states' => DB::table('queue_states')->count(),
            'albums' => DB::table('albums')->count(),
            'artists' => DB::table('artists')->count(),
            'playlists' => DB::table('playlists')->count(),
        ];
    }

    /**
     * @return array{logs: int, accepted_logs: int, acceptances: int, by_document: array<string, int>}
     */
    private function consentSnapshot(): array
    {
        $byDocument = [];

        if (Schema::hasTable('consent_acceptances')) {
            DB::table('consent_acceptances')
                ->select('document', DB::raw('count(*) as total'))
                ->groupBy('document')
                ->orderBy('document')
                ->each(static function (object $row) use (&$byDocument): void {
                    $byDocument[$row->document] = (int) $row->total;
                });
        }

        ksort($byDocument);

        return [
            'logs' => Schema::hasTable('user_consent_logs') ? DB::table('user_consent_logs')->count() : 0,
            'accepted_logs' => Schema::hasTable('user_consent_logs')
                ? DB::table('user_consent_logs')->where('accepted', true)->count()
                : 0,
            'acceptances' => Schema::hasTable('consent_acceptances') ? DB::table('consent_acceptances')->count() : 0,
            'by_document' => $byDocument,
        ];
    }

    /**
     * @return array{total: int, empty: int, null: int}
     */
    private function passwordSnapshot(): array
    {
        return [
            'total' => DB::table('users')->count(),
            'empty' => DB::table('users')->where('password', '')->count(),
            'null' => DB::table('users')->whereNull('password')->count(),
        ];
    }

    /**
     * @return array{keys: list<string>, count: int, unknown_keys: list<string>}
     */
    private function settingsSnapshot(): array
    {
        $keys = DB::table('settings')
            ->orderBy('key')
            ->pluck('key')
            ->unique()
            ->values()
            ->all();

        $known = [
            ...LegacyV92Profile::LEGACY_SETTINGS,
            'embedded_pages',
            'legal_terms_url',
            'legal_privacy_url',
            'legal_terms_text',
            'legal_privacy_text',
            'legal_version',
            'ai',
            'promo_banners',
            'remove_plus',
            'youtube_api_key',
            LegacyV92Profile::MARKER_KEY,
            LegacyV92Profile::LOCK_KEY,
        ];

        $unknown = array_values(array_filter(
            $keys,
            static fn (string $key): bool => !in_array($key, $known, true) && !str_starts_with($key, 'legacy.'),
        ));

        return [
            'keys' => $keys,
            'count' => count($keys),
            'unknown_keys' => $unknown,
        ];
    }

    /**
     * @return array{local_paths: int, remote_episodes: int, checked: int, missing: int}
     */
    private function mediaSnapshot(): array
    {
        $songs = DB::table('songs')->get(['path', 'podcast_id']);
        $local = 0;
        $remote = 0;
        $checked = 0;
        $missing = 0;

        foreach ($songs as $song) {
            $path = (string) $song->path;

            if ($song->podcast_id !== null || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                $remote++;
                continue;
            }

            $local++;
            $checked++;

            if (!file_exists($path)) {
                $missing++;
            }
        }

        return [
            'local_paths' => $local,
            'remote_episodes' => $remote,
            'checked' => $checked,
            'missing' => $missing,
        ];
    }

    /**
     * @return array<string, int|list<string>>
     */
    private function legacySnapshot(): array
    {
        $snapshot = [
            'manager_artist_rows' => Schema::hasTable('manager_artist') ? DB::table('manager_artist')->count() : 0,
            'user_consent_log_rows' => Schema::hasTable('user_consent_logs')
                ? DB::table('user_consent_logs')->count()
                : 0,
            'songs_uploaded_by_id_rows' => $this->countNonNull('songs', 'uploaded_by_id'),
            'songs_artist_user_id_rows' => $this->countNonNull('songs', 'artist_user_id'),
            'songs_cover_rows' => $this->countNonEmpty('songs', 'cover'),
            'radio_stream_host_rows' => $this->countNonNull('radio_stations', 'stream_host'),
            'radio_uploaded_by_id_rows' => $this->countNonNull('radio_stations', 'uploaded_by_id'),
            'podcasts_public_rows' => Schema::hasColumn('podcasts', 'is_public')
                ? DB::table('podcasts')->where('is_public', true)->count()
                : 0,
            'users_consent_field_rows' => $this->countUsersConsentFields(),
            'extra_permissions' => $this->extraPermissions(),
        ];

        ksort($snapshot);

        return $snapshot;
    }

    private function countNonNull(string $table, string $column): int
    {
        return Schema::hasColumn($table, $column) ? DB::table($table)->whereNotNull($column)->count() : 0;
    }

    private function countNonEmpty(string $table, string $column): int
    {
        return Schema::hasColumn($table, $column) ? DB::table($table)->where($column, '!=', '')->count() : 0;
    }

    private function countUsersConsentFields(): int
    {
        if (!Schema::hasColumn('users', 'terms_accepted_at')) {
            return 0;
        }

        return DB::table('users')
            ->where(static function ($query): void {
                $query
                    ->whereNotNull('terms_accepted_at')
                    ->orWhereNotNull('privacy_accepted_at')
                    ->orWhereNotNull('age_verified_at');
            })
            ->count();
    }

    /**
     * @return list<string>
     */
    private function extraPermissions(): array
    {
        $canonical = array_map(static fn (Permission $permission): string => $permission->value, Permission::cases());

        return DB::table('permissions')->whereNotIn('name', $canonical)->orderBy('name')->pluck('name')->all();
    }

    /**
     * @param array<string, mixed>|null $marker
     *
     * @return array<string, mixed>
     */
    private function markerReport(?array $marker): array
    {
        return [
            'present' => $marker !== null,
            'key' => LegacyV92Profile::MARKER_KEY,
            'completed_at' => $marker['completed_at'] ?? null,
            'source_version' => $marker['source_version'] ?? null,
            'counts' => $marker['counts'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readMarker(): ?array
    {
        if (!Schema::hasColumn('settings', 'organization_id')) {
            return null;
        }

        $organizationId = DB::table('organizations')->where('slug', Organization::DEFAULT_SLUG)->value('id');

        if ($organizationId === null) {
            return null;
        }

        $value = DB::table('settings')
            ->where('organization_id', $organizationId)
            ->where('key', LegacyV92Profile::MARKER_KEY)
            ->value('value');

        if ($value === null) {
            return null;
        }

        $marker = json_decode((string) $value, true);

        return is_array($marker) ? $marker : null;
    }

    /**
     * @param array<string, mixed> $source
     * @param array<string, int> $counts
     */
    private function writeMarker(array $source, array $counts, ?string $reportPath): void
    {
        Setting::set(
            LegacyV92Profile::MARKER_KEY,
            [
                'source_version' => $source['version'],
                'schema_version' => self::schemaVersion(),
                'completed_at' => CarbonImmutable::now()->toIso8601String(),
                'report_path' => $reportPath,
                'counts' => $counts,
            ],
            Organization::default(),
        );
    }

    private static function schemaVersion(): ?string
    {
        return File::exists(base_path('.version')) ? trim(File::get(base_path('.version'))) : null;
    }

    private function acquireLock(): bool
    {
        $organization = Organization::default();
        $inserted = DB::table('settings')->insertOrIgnore([
            'organization_id' => $organization->id,
            'key' => LegacyV92Profile::LOCK_KEY,
            'value' => json_encode(['acquired_at' => CarbonImmutable::now()->toIso8601String()], JSON_THROW_ON_ERROR),
        ]);

        if ($inserted === 1) {
            return true;
        }

        $lock = DB::table('settings')
            ->where('organization_id', $organization->id)
            ->where('key', LegacyV92Profile::LOCK_KEY)
            ->first();

        if ($lock === null) {
            return false;
        }

        $value = json_decode((string) $lock->value, true);
        $acquiredAt = is_array($value) && is_string($value['acquired_at'] ?? null)
            ? CarbonImmutable::parse($value['acquired_at'])
            : null;

        if ($acquiredAt === null || $acquiredAt->gt(CarbonImmutable::now()->subHour())) {
            return false;
        }

        DB::table('settings')
            ->where('organization_id', $organization->id)
            ->where('key', LegacyV92Profile::LOCK_KEY)
            ->update(['value' => json_encode([
                'acquired_at' => CarbonImmutable::now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR)]);

        return true;
    }

    private function releaseLock(): void
    {
        DB::table('settings')
            ->where('organization_id', Organization::default()->id)
            ->where('key', LegacyV92Profile::LOCK_KEY)
            ->delete();
    }

    /**
     * @return list<string>
     */
    private static function decodeJsonArray(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn (mixed $origin): bool => is_string($origin)));
    }

    private static function originOf(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            return null;
        }

        $scheme = strtolower((string) $uri->scheme());
        $host = $uri->host();

        if (!in_array($scheme, ['http', 'https'], true) || $host === null || $host === '') {
            return null;
        }

        $port = $uri->port();

        return $port === null
            ? sprintf('%s://%s', $scheme, strtolower($host))
            : sprintf('%s://%s:%d', $scheme, strtolower($host), $port);
    }

    private static function consentSource(object $user): string
    {
        $email = (string) $user->email;

        if (is_string($user->sso_provider) && $user->sso_provider !== '') {
            return ConsentSource::GOOGLE->value;
        }

        if (str_ends_with($email, '@anonymous.koel.dev')) {
            return ConsentSource::ANONYMOUS->value;
        }

        if ($user->invitation_token !== null && $user->invitation_token !== '' || $user->invited_by_id !== null) {
            return ConsentSource::INVITATION->value;
        }

        return ConsentSource::REGISTRATION->value;
    }

    private static function timestamp(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->toDateTimeString();
        }

        if (is_string($value) && $value !== '') {
            return CarbonImmutable::parse($value)->toDateTimeString();
        }

        return CarbonImmutable::now()->toDateTimeString();
    }

    private static function consentKey(int $userId, string $document, string $acceptedAt, string $fingerprint): string
    {
        return implode('|', [$userId, $document, $acceptedAt, $fingerprint]);
    }
}

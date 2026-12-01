<?php

namespace Tests\Feature\Migration;

use App\Models\Organization;
use App\Models\Setting;
use App\Services\Upgrade\LegacyV92Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\Feature\Migration\Concerns\RunsWithoutTestTransaction;
use Tests\Feature\Migration\Concerns\SeedsLegacyV92;
use Tests\TestCase;

class UpgradeDataFailClosedTest extends TestCase
{
    use RunsWithoutTestTransaction;
    use SeedsLegacyV92;

    #[Test]
    public function refusesAnUnknownAppliedMigrationWithoutWriting(): void
    {
        $this->seedLegacyV92();

        DB::table('migrations')->insert([
            'migration' => '2099_01_01_000000_future_migration',
            'batch' => 99,
        ]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertStringContainsString('2099_01_01_000000_future_migration', implode(' ', $report['errors']));
        $this->assertNothingWasWritten();

        unlink($reportPath);
    }

    #[Test]
    public function refusesAnUnknownAppliedMigrationOnDryRunWithoutWriting(): void
    {
        $this->seedLegacyV92();

        DB::table('migrations')->insert([
            'migration' => '2099_01_01_000000_future_migration',
            'batch' => 99,
        ]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--dry-run' => true,
            '--report' => $reportPath,
        ])->assertFailed();

        $this->assertNothingWasWritten();

        unlink($reportPath);
    }

    #[Test]
    public function refusesAnUnknownAssignedRoleWithoutWriting(): void
    {
        $fixture = $this->seedLegacyV92();
        $wizard = RoleModel::findOrCreate('wizard', 'api');

        DB::table('model_has_roles')
            ->where('model_type', 'App\\Models\\User')
            ->where('model_id', $fixture['users']['users'][0])
            ->delete();

        DB::table('model_has_roles')->insert([
            'role_id' => $wizard->id,
            'model_type' => 'App\\Models\\User',
            'model_id' => $fixture['users']['users'][0],
        ]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertStringContainsString('wizard', implode(' ', $report['errors']));
        $this->assertSame(1, DB::table('model_has_roles')->where('role_id', $wizard->id)->count());
        $this->assertSame(
            3,
            DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', 'manager')
                ->count(),
        );
        $this->assertSame(0, DB::table('consent_acceptances')->count());
        $this->assertSame(99, DB::table('users')->where('password', '')->count());
        $this->assertNull(Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));

        unlink($reportPath);
    }

    #[Test]
    public function refusesAnIncompleteLegacyMigrationSetWithoutWriting(): void
    {
        $this->seedLegacyV92();

        DB::table('migrations')->where('migration', '2026_02_02_200550_add_cover_to_songs_table')->delete();

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertStringContainsString('2026_02_02_200550_add_cover_to_songs_table', implode(
            ' ',
            $report['errors'],
        ));
        $this->assertNothingWasWritten();

        unlink($reportPath);
    }

    #[Test]
    public function refusesASourceThatDoesNotMatchTheRehearsedCounts(): void
    {
        $this->seedLegacyV92();

        DB::table('user_consent_logs')->orderBy('id')->limit(1)->delete();

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertStringContainsString('user_consent_logs', implode(' ', $report['errors']));
        $this->assertNothingWasWritten();

        unlink($reportPath);
    }

    #[Test]
    public function refusesToGuessWhenConsentLogsExistWithoutLegalSettings(): void
    {
        $this->seedLegacyV92();

        DB::table('settings')
            ->whereIn('key', ['terms_url', 'privacy_url'])
            ->update(['value' => json_encode('')]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertStringContainsString('legal settings are not configured', implode(' ', $report['errors']));
        $this->assertNothingWasWritten();

        unlink($reportPath);
    }

    #[Test]
    public function refusesAnUnsupportedSourceVersion(): void
    {
        $this->seedLegacyV92();

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.3',
            '--report' => $reportPath,
        ])->assertFailed();

        $this->assertNothingWasWritten();

        unlink($reportPath);
    }

    #[Test]
    public function reportsNothingToDoOnACleanDatabaseWithoutLegacyMarkers(): void
    {
        $reportPath = $this->newReportPath();

        $this
            ->artisan('zapar:upgrade-data', [
                '--from' => '9.2',
                '--report' => $reportPath,
            ])
            ->expectsOutputToContain('nothing to upgrade')
            ->assertSuccessful();

        $report = $this->readReport($reportPath);

        $this->assertSame('nothing_to_do', $report['status']);
        $this->assertNull($report['source']['version']);
        $this->assertNull(Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));

        unlink($reportPath);
    }

    private function assertNothingWasWritten(): void
    {
        $this->assertSame(
            ['admin' => 1, 'artist' => 25, 'manager' => 3, 'moderator' => 1, 'user' => 114],
            $this->roleCounts(),
        );
        $this->assertSame(0, DB::table('consent_acceptances')->count());
        $this->assertSame(99, DB::table('users')->where('password', '')->count());
        $this->assertSame(5, DB::table('users')->whereNotNull('invited_by_id')->count());
        $this->assertSame('Welcome to the legacy site', Setting::get('welcome_message'));
        $this->assertNull(Setting::get('legal_terms_url'));
        $this->assertNull(Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));
        $this->assertSame(0, DB::table('radio_stations')->whereNotNull('stream_origins')->count());
        $this->assertNull(DB::table('organizations')->whereNotNull('owner_id')->value('owner_id'));
    }

    /**
     * @return array<string, int>
     */
    private function roleCounts(): array
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->select('roles.name', DB::raw('count(*) as total'))
            ->groupBy('roles.name')
            ->orderBy('roles.name')
            ->pluck('total', 'name')
            ->map(static fn (int|string $total): int => (int) $total)
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function readReport(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true);

        $this->assertIsArray($decoded);

        return $decoded;
    }

    private function newReportPath(): string
    {
        return sys_get_temp_dir() . '/zapar-upgrade-' . Str::uuid() . '.json';
    }
}

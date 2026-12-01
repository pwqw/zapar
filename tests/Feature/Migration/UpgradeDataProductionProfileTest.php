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

class UpgradeDataProductionProfileTest extends TestCase
{
    use RunsWithoutTestTransaction;
    use SeedsLegacyV92;

    #[Test]
    public function toleratesGrowthInTablesTheUpgradeDoesNotRewrite(): void
    {
        $fixture = $this->seedLegacyV92();
        $this->growSource($fixture);
        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--report' => $reportPath,
        ])->assertSuccessful();

        $report = $this->readReport($reportPath);

        $this->assertSame('pass', $report['status']);
        $this->assertSame('production', $report['profile']);
        $this->assertSame(569, $report['sourceCounts']['personal_access_tokens']);
        $this->assertSame(1169, $report['sourceCounts']['audits']);
        $this->assertSame(266, $report['sourceCounts']['interactions']);
        $this->assertSame(144, $report['sourceCounts']['users']);
        $this->assertSame(144, $report['sourceCounts']['model_has_roles']);
        $this->assertNotNull(Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));

        unlink($reportPath);
    }

    #[Test]
    public function rehearsalRejectsTheSameGrowth(): void
    {
        $fixture = $this->seedLegacyV92();
        $this->growSource($fixture);
        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertFalse($report['rolled_back']);
        $this->assertStringContainsString('personal_access_tokens', implode(' ', $report['errors']));
        $this->assertStringContainsString('audits', implode(' ', $report['errors']));
        $this->assertNull(Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));

        unlink($reportPath);
    }

    #[Test]
    public function rejectsARoleWithoutDestinationInProduction(): void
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
            '--profile' => 'production',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertFalse($report['rolled_back']);
        $this->assertStringContainsString('wizard', implode(' ', $report['errors']));
        $this->assertInvariantIsOk($report, 'role_destinations', false);

        unlink($reportPath);
    }

    #[Test]
    public function rejectsAnUnknownConsentTypeInProduction(): void
    {
        $fixture = $this->seedLegacyV92();

        DB::table('user_consent_logs')->insert([
            'user_id' => $fixture['users']['users'][0],
            'consent_type' => 'marketing',
            'version' => '1.0',
            'ip_address' => null,
            'user_agent' => null,
            'accepted' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'production',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertFalse($report['rolled_back']);
        $this->assertStringContainsString('marketing', implode(' ', $report['errors']));
        $this->assertInvariantIsOk($report, 'known_consent_types', false);

        unlink($reportPath);
    }

    #[Test]
    public function rejectsASourceWithoutAnAdminInProduction(): void
    {
        $fixture = $this->seedLegacyV92();

        DB::table('model_has_roles')
            ->where('model_type', 'App\\Models\\User')
            ->where('model_id', $fixture['users']['admin'])
            ->update(['role_id' => $fixture['roles']['user']]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'production',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertFalse($report['rolled_back']);
        $this->assertStringContainsString('No admin', implode(' ', $report['errors']));
        $this->assertInvariantIsOk($report, 'admin_owner_available', false);
        $this->assertInvariantIsOk($report, 'single_role_per_user', true);

        unlink($reportPath);
    }

    /**
     * @param array<string, mixed> $fixture
     */
    private function growSource(array $fixture): void
    {
        $userId = $fixture['users']['users'][0];
        $songId = $fixture['songs']['public'][0];

        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => 'App\\Models\\User',
            'tokenable_id' => $userId,
            'name' => 'post-seed-token',
            'token' => hash('sha256', 'post-seed-token'),
            'abilities' => '["*"]',
            'last_used_at' => null,
            'expires_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('audits')->insert([
            'user_type' => 'App\\Models\\User',
            'user_id' => $fixture['users']['admin'],
            'event' => 'updated',
            'auditable_type' => 'App\\Models\\Song',
            'auditable_id' => $songId,
            'old_values' => '{}',
            'new_values' => '{}',
            'url' => null,
            'ip_address' => null,
            'user_agent' => null,
            'tags' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($index = 0; $index < 3; $index++) {
            DB::table('interactions')->insert([
                'user_id' => $userId,
                'song_id' => $songId,
                'play_count' => 1,
                'created_at' => now(),
                'updated_at' => now(),
                'last_played_at' => now(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $report
     */
    private function assertInvariantIsOk(array $report, string $name, bool $expected): void
    {
        $matched = array_values(array_filter(
            $report['invariants'],
            static fn (array $invariant): bool => $invariant['name'] === $name,
        ));

        $this->assertCount(1, $matched);
        $this->assertSame($expected, $matched[0]['ok']);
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

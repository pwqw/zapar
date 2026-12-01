<?php

namespace Tests\Feature\Migration;

use App\Models\Organization;
use App\Models\Setting;
use App\Services\Upgrade\LegacyV92Profile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Migration\Concerns\RunsWithoutTestTransaction;
use Tests\Feature\Migration\Concerns\SeedsLegacyV92;
use Tests\TestCase;

class UpgradeDataPreflightTest extends TestCase
{
    use RunsWithoutTestTransaction;
    use SeedsLegacyV92;

    #[Test]
    public function preflightToleratesAPendingRepositoryMigrationAndWritesNothing(): void
    {
        $this->seedLegacyV92();

        $migration = '2026_11_30_140000_add_soft_deletes_to_users_table';
        DB::table('migrations')->where('migration', $migration)->delete();

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--preflight' => true,
            '--report' => $reportPath,
        ])->assertSuccessful();

        $report = $this->readReport($reportPath);

        $this->assertSame('pass', $report['status']);
        $this->assertTrue($report['dry_run']);
        $this->assertTrue($report['preflight']);
        $this->assertSame('production', $report['profile']);
        $this->assertInvariantIsOk($report, 'schema_current', true);
        $this->assertSame(0, DB::table('consent_acceptances')->count());
        $this->assertSame(99, DB::table('users')->where('password', '')->count());
        $this->assertNull(Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertFalse($report['rolled_back']);
        $this->assertStringContainsString('not up to date', implode(' ', $report['errors']));
        $this->assertStringContainsString($migration, implode(' ', $report['errors']));
        $this->assertInvariantIsOk($report, 'schema_current', false);

        unlink($reportPath);
    }

    #[Test]
    public function preflightPassesOnARawV92Schema(): void
    {
        $this->seedLegacyV92();
        $this->removeRepositoryMigrations();
        $this->restoreRawV92Schema();

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--preflight' => true,
            '--report' => $reportPath,
        ])->assertSuccessful();

        $report = $this->readReport($reportPath);

        $this->assertSame('pass', $report['status']);
        $this->assertSame('production', $report['profile']);
        $this->assertTrue($report['preflight']);
        $this->assertTrue($report['dry_run']);
        $this->assertNull($report['before']);
        $this->assertNull($report['changes']);
        $this->assertInvariantIsOk($report, 'required_tables', true);
        $this->assertFalse(Schema::hasTable('licenses'));
        $this->assertFalse(Schema::hasColumn('organizations', 'owner_id'));
        $this->assertSame(0, DB::table('settings')->where('key', LegacyV92Profile::MARKER_KEY)->count());

        unlink($reportPath);
    }

    private function removeRepositoryMigrations(): void
    {
        DB::table('migrations')->whereNotIn('migration', LegacyV92Profile::LEGACY_MIGRATIONS)->delete();
    }

    private function restoreRawV92Schema(): void
    {
        Schema::dropIfExists('licenses');
        Schema::dropIfExists('consent_acceptances');

        Schema::table('organizations', static function (Blueprint $table): void {
            $table->dropForeign(['owner_id']);
            $table->dropIndex(['owner_id']);
            $table->dropColumn('owner_id');
        });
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

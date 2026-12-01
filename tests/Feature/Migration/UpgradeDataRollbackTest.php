<?php

namespace Tests\Feature\Migration;

use App\Models\Setting;
use App\Services\Upgrade\LegacyV92Profile;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Feature\Migration\Concerns\RunsWithoutTestTransaction;
use Tests\Feature\Migration\Concerns\SeedsLegacyV92;
use Tests\TestCase;

class UpgradeDataRollbackTest extends TestCase
{
    use RunsWithoutTestTransaction;
    use SeedsLegacyV92;

    #[Test]
    public function aFailureMidwayRollsBackEveryPreviousBlock(): void
    {
        $this->seedLegacyV92();

        DB::listen(static function (QueryExecuted $query): void {
            $sql = strtolower(ltrim($query->sql));

            if (str_starts_with($sql, 'insert') && str_contains($sql, 'consent_acceptances')) {
                throw new RuntimeException('Simulated failure while inserting consent acceptances.');
            }
        });

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertFailed();

        $report = $this->readReport($reportPath);

        $this->assertSame('failed', $report['status']);
        $this->assertTrue($report['rolled_back']);
        $this->assertSame(
            ['admin' => 1, 'artist' => 25, 'manager' => 3, 'moderator' => 1, 'user' => 114],
            $this->roleCounts(),
        );
        $this->assertSame(0, DB::table('consent_acceptances')->count());
        $this->assertSame(99, DB::table('users')->where('password', '')->count());
        $this->assertSame(5, DB::table('users')->whereNotNull('invited_by_id')->count());
        $this->assertSame('Welcome to the legacy site', Setting::get('welcome_message'));
        $this->assertNull(Setting::get('legal_terms_url'));
        $this->assertNull(Setting::get(LegacyV92Profile::MARKER_KEY));
        $this->assertSame(0, DB::table('radio_stations')->whereNotNull('stream_origins')->count());

        unlink($reportPath);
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

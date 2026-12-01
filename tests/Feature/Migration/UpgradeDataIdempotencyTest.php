<?php

namespace Tests\Feature\Migration;

use App\Enums\Acl\Role;
use App\Models\Organization;
use App\Models\Setting;
use App\Services\Upgrade\LegacyV92Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Migration\Concerns\RunsWithoutTestTransaction;
use Tests\Feature\Migration\Concerns\SeedsLegacyV92;
use Tests\TestCase;

class UpgradeDataIdempotencyTest extends TestCase
{
    use RunsWithoutTestTransaction;
    use SeedsLegacyV92;

    #[Test]
    public function runningTheUpgradeTwiceDoesNotDuplicateOrDeleteAnything(): void
    {
        $this->seedLegacyV92();
        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertSuccessful();

        $firstSnapshot = $this->snapshot();
        $firstMarker = Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default());
        $firstConsentCount = DB::table('consent_acceptances')->count();

        $this
            ->artisan('zapar:upgrade-data', [
                '--from' => '9.2',
                '--profile' => 'rehearsal',
                '--report' => $reportPath,
            ])
            ->expectsOutputToContain('already upgraded')
            ->assertSuccessful();

        $this->assertSame($firstSnapshot, $this->snapshot());
        $this->assertSame($firstMarker, Setting::get(LegacyV92Profile::MARKER_KEY, Organization::default()));
        $this->assertSame($firstConsentCount, DB::table('consent_acceptances')->count());
        $this->assertSame(272, DB::table('consent_acceptances')->count());
        $this->assertSame(29, $this->roleCount(Role::MANAGER));
        $this->assertSame(99, DB::table('users')->whereNull('password')->count());

        unlink($reportPath);
    }

    /**
     * @return array<string, int>
     */
    private function snapshot(): array
    {
        $snapshot = [];

        foreach (LegacyV92Profile::REQUIRED_TABLES as $table) {
            $snapshot[$table] = DB::table($table)->count();
        }

        return $snapshot;
    }

    private function roleCount(Role $role): int
    {
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', $role->value)
            ->count();
    }

    private function newReportPath(): string
    {
        return sys_get_temp_dir() . '/zapar-upgrade-' . Str::uuid() . '.json';
    }
}

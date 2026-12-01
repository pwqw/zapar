<?php

namespace Tests\Feature\Migration;

use App\Models\Organization;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Migration\Concerns\RunsWithoutTestTransaction;
use Tests\Feature\Migration\Concerns\SeedsLegacyV92;
use Tests\TestCase;

class UpgradeDataCommandTest extends TestCase
{
    use RunsWithoutTestTransaction;
    use SeedsLegacyV92;

    #[Test]
    // @mago-ignore lint:halstead
    public function upgradesTheLegacyDataSetWithParity(): void
    {
        $fixture = $this->seedLegacyV92();
        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertSuccessful();

        $this->assertSame(144, DB::table('users')->count());
        $this->assertSame(252, DB::table('songs')->count());
        $this->assertSame(18, DB::table('albums')->count());
        $this->assertSame(15, DB::table('artists')->count());
        $this->assertSame(2, DB::table('playlists')->count());
        $this->assertSame(3, DB::table('radio_stations')->count());
        $this->assertSame(3, DB::table('podcasts')->count());
        $this->assertSame(20, DB::table('favorites')->count());
        $this->assertSame(263, DB::table('interactions')->count());
        $this->assertSame(87, DB::table('genre_song')->count());
        $this->assertSame(24, DB::table('podcast_user')->count());
        $this->assertSame(142, DB::table('queue_states')->count());
        $this->assertSame(1168, DB::table('audits')->count());
        $this->assertSame(568, DB::table('personal_access_tokens')->count());

        $this->assertSame(['admin' => 1, 'manager' => 29, 'user' => 114], $this->roleCounts());

        $this->assertSame(12, DB::table('users')->where('verified', true)->count());
        $this->assertSame(
            0,
            DB::table('users')->where('id', $fixture['users']['admin'])->where('verified', true)->count(),
        );
        $this->assertSame(
            12,
            DB::table('users')->where('verified', true)->whereIn('id', $fixture['users']['verified'])->count(),
        );

        $this->assertSame(243, DB::table('songs')->where('is_public', true)->count());
        $this->assertSame(9, DB::table('songs')->where('is_public', false)->count());
        $this->assertSame(3, DB::table('radio_stations')->where('is_public', true)->count());
        $this->assertSame(3, DB::table('podcasts')->where('is_public', true)->count());
        $this->assertSame(3, DB::table('radio_stations')->whereNotNull('stream_origins')->count());

        $this->assertSame(408, DB::table('user_consent_logs')->count());
        $this->assertSame(272, DB::table('consent_acceptances')->count());
        $this->assertSame(0, DB::table('users')->where('password', '')->count());
        $this->assertSame(99, DB::table('users')->whereNull('password')->count());
        $this->assertSame(0, DB::table('users')->whereNotNull('invited_by_id')->count());
        $this->assertSame(0, DB::table('users')->whereNull('invitation_accepted_at')->count());

        $this->assertSame(
            1,
            DB::table('songs')->where('id', $fixture['songs']['local'][0])->whereNotNull('owner_id')->count(),
        );

        $organization = Organization::default();
        $organization->refresh();
        $this->assertSame($fixture['users']['admin'], $organization->owner_id);

        $this->assertNotNull(Setting::get('embedded_pages'));
        $this->assertSame('/#/document/terms', Setting::get('legal_terms_url'));
        $this->assertSame('/#/document/privacy', Setting::get('legal_privacy_url'));
        $this->assertSame('Legacy description', Setting::get('branding', $organization)['description']);
        $this->assertIsArray(Setting::get('welcome_message'));
        $this->assertSame('Welcome to the legacy site', Setting::get('welcome_message')['body']);
        $this->assertSame('Welcome to the legacy site', Setting::get('legacy.welcome_message'));
        $this->assertSame('/#/document/terms', Setting::get('terms_url'));
        $this->assertNotNull(Setting::get('zapar_upgrade_data', Organization::default()));

        $report = $this->readReport($reportPath);
        $json = file_get_contents($reportPath);

        $this->assertSame('pass', $report['status']);
        $this->assertFalse($report['dry_run']);
        $this->assertSame('rehearsal', $report['profile']);
        $this->assertSame(144, $report['sourceCounts']['users']);
        $this->assertSame(252, $report['sourceCounts']['songs']);
        $this->assertSame(408, $report['sourceCounts']['user_consent_logs']);
        $this->assertNotEmpty($report['invariants']);
        $this->assertTrue(array_reduce(
            $report['invariants'],
            static fn (bool $carry, array $invariant): bool => $carry && (bool) $invariant['ok'],
            true,
        ));
        $this->assertSame('9.2', $report['source']['version']);
        $this->assertEquals(
            ['manager' => 3, 'moderator' => 1, 'artist' => 25, 'user' => 114, 'admin' => 1],
            $report['changes']['roles']['source'],
        );
        $this->assertEquals(['admin' => 1, 'manager' => 29, 'user' => 114], $report['changes']['roles']['target']);
        $this->assertSame(97, $report['before']['media']['local_paths']);
        $this->assertSame(155, $report['before']['media']['remote_episodes']);
        $this->assertSame(97, $report['before']['media']['missing']);
        $this->assertStringNotContainsString('legacy-user-', $json);
        $this->assertStringNotContainsString('Legacy User', $json);
        $this->assertStringNotContainsString('/legacy/media', $json);

        foreach ($report['tables'] as $table) {
            $this->assertNotNull($table['after']);
            $this->assertGreaterThanOrEqual($table['before'], $table['after']);
        }

        unlink($reportPath);
    }

    #[Test]
    public function writesNothingOnDryRun(): void
    {
        $this->seedLegacyV92();
        $reportPath = $this->newReportPath();

        $this
            ->artisan('zapar:upgrade-data', [
                '--from' => '9.2',
                '--profile' => 'rehearsal',
                '--dry-run' => true,
                '--report' => $reportPath,
            ])
            ->expectsOutputToContain('would be inserted')
            ->assertSuccessful();

        $this->assertSame(
            ['admin' => 1, 'artist' => 25, 'manager' => 3, 'moderator' => 1, 'user' => 114],
            $this->roleCounts(),
        );
        $this->assertSame(0, DB::table('consent_acceptances')->count());
        $this->assertSame(99, DB::table('users')->where('password', '')->count());
        $this->assertSame(5, DB::table('users')->whereNotNull('invited_by_id')->count());
        $this->assertNull(Setting::get('zapar_upgrade_data'));
        $this->assertSame('Welcome to the legacy site', Setting::get('welcome_message'));

        $report = $this->readReport($reportPath);

        $this->assertTrue($report['dry_run']);
        $this->assertSame('pass', $report['status']);
        $this->assertSame(272, $report['changes']['consent']['would_insert']);
        $this->assertSame(99, $report['changes']['users']['passwords_emptied']);

        unlink($reportPath);
    }

    #[Test]
    public function preservesUnknownSettingsUnderTheLegacyPrefix(): void
    {
        $this->seedLegacyV92();

        DB::table('settings')->insert([
            'organization_id' => null,
            'key' => 'custom_legacy_key',
            'value' => json_encode('keep-me'),
        ]);

        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertSuccessful();

        $this->assertSame('keep-me', Setting::get('custom_legacy_key'));
        $this->assertSame('keep-me', Setting::get('legacy.custom_legacy_key'));

        $report = $this->readReport($reportPath);

        $this->assertContains('legacy.custom_legacy_key', $report['changes']['settings']['mapped']);

        unlink($reportPath);
    }

    #[Test]
    public function keepsPrivateSongsPrivateAndLeavesVerifiedFlagsAlone(): void
    {
        $fixture = $this->seedLegacyV92();
        $reportPath = $this->newReportPath();

        $this->artisan('zapar:upgrade-data', [
            '--from' => '9.2',
            '--profile' => 'rehearsal',
            '--report' => $reportPath,
        ])->assertSuccessful();

        $private = DB::table('songs')->whereIn('id', $fixture['songs']['private'])->pluck('is_public')->all();

        $this->assertCount(9, $private);
        $this->assertSame([0], array_values(array_unique(array_map('intval', $private))));

        foreach ($fixture['users']['verified'] as $userId) {
            $this->assertSame(1, (int) DB::table('users')->where('id', $userId)->value('verified'));
        }

        $admin = DB::table('users')->where('id', $fixture['users']['admin'])->first(['verified']);
        $this->assertSame(0, (int) $admin->verified);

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

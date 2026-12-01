<?php

namespace App\Console\Commands;

use App\Services\Upgrade\UpgradeDataService;
use Illuminate\Console\Command;
use Throwable;

// @mago-ignore lint:cyclomatic-complexity,kan-defect
class UpgradeDataCommand extends Command
{
    protected $signature = 'zapar:upgrade-data
        {--from= : Source version to upgrade from. Only 9.2 is supported.}
        {--profile=production : Source profile to validate: production or rehearsal}
        {--preflight : Read-only inspection that tolerates pending repository migrations}
        {--dry-run : Validate the source and report the planned changes without writing}
        {--report=storage/app/zapar-upgrade.json : Path for the JSON parity report}';

    protected $description = 'Upgrade the zapar v9.2 production data to the current schema';

    private const array PROFILES = ['production', 'rehearsal'];

    public function handle(UpgradeDataService $service): int
    {
        $profile = (string) $this->option('profile');

        if (!in_array($profile, self::PROFILES, true)) {
            $this->components->error(sprintf(
                'Invalid profile "%s". Use one of: %s.',
                $profile,
                implode(', ', self::PROFILES),
            ));

            return self::FAILURE;
        }

        $preflight = (bool) $this->option('preflight');
        $dryRun = (bool) $this->option('dry-run') || $preflight;
        $report = $service->upgrade($this->option('from'), $dryRun, $this->option('report'), $profile, $preflight);

        try {
            $reportPath = $service->writeReport($report, $this->option('report'));
        } catch (Throwable $exception) {
            $this->components->error(sprintf(
                'The upgrade ran, but the report could not be written (%s).',
                $exception::class,
            ));

            return self::FAILURE;
        }

        $this->renderReport($report, $reportPath);

        return $report['status'] === 'failed' ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param array<string, mixed> $report
     */
    private function renderReport(array $report, ?string $reportPath): void
    {
        $status = (string) $report['status'];

        if ($status === 'failed') {
            $rolledBack = (bool) ($report['rolled_back'] ?? false);

            $this->components->error(
                $rolledBack
                    ? 'Data upgrade failed closed; the transaction was rolled back.'
                    : 'Data upgrade failed; check the report.',
            );

            foreach ($report['errors'] as $error) {
                $this->line('  - ' . $error);
            }

            if ($reportPath !== null) {
                $this->line('Report: ' . $reportPath);
            }

            return;
        }

        if ($status === 'nothing_to_do') {
            $this->components->info('No v9.2 legacy markers were found; there is nothing to upgrade.');

            return;
        }

        if ($status === 'already_applied') {
            $completedAt = $report['marker']['completed_at'] ?? 'unknown';

            $this->components->info(sprintf(
                'The v9.2 data was already upgraded (marker completed at %s).',
                $completedAt,
            ));

            return;
        }

        if ((bool) $report['dry_run']) {
            $this->components->info(
                (bool) ($report['preflight'] ?? false)
                    ? 'Preflight: no database changes were written.'
                    : 'Dry run: no database changes were written.',
            );
        }

        $invariants = $report['invariants'] ?? [];

        if ($invariants !== []) {
            $passed = count(array_filter($invariants, static fn (array $invariant): bool => (bool) $invariant['ok']));

            $this->line(sprintf(
                'Profile "%s": %d/%d invariants passed.',
                $report['profile'] ?? 'production',
                $passed,
                count($invariants),
            ));
        }

        $this->renderSummary($report);

        if ($reportPath !== null) {
            $this->line('Report: ' . $reportPath);
        }

        $this->components->info('Data upgrade completed with parity.');
    }

    /**
     * @param array<string, mixed> $report
     */
    // @mago-ignore lint:halstead
    private function renderSummary(array $report): void
    {
        $changes = $report['changes'] ?? [];
        $roles = $changes['roles'] ?? [];
        $verification = $changes['users']['verified'] ?? $report['before']['verification'] ?? null;
        $visibility = $report['before']['visibility'] ?? null;
        $consent = $changes['consent'] ?? $report['before']['consent'] ?? [];
        $tables = $report['tables'] ?? [];

        $this->line(sprintf(
            'Source: v%s (%d applied migrations, %d known legacy).',
            $report['source']['version'] ?? '9.2',
            $report['source']['applied_migrations'] ?? 0,
            $report['source']['legacy_migrations'] ?? 0,
        ));

        if ($roles !== []) {
            $source = $this->formatCounts($roles['source'] ?? []);
            $target = $this->formatCounts($roles['target'] ?? []);

            $this->line(sprintf('Roles: source [%s] -> destination [%s].', $source, $target));
        }

        if (is_array($verification)) {
            $this->line(sprintf(
                'Verified: %d total (%s); admin verified: %s.',
                (int) ($verification['total'] ?? 0),
                $this->formatCounts($verification['by_source_role'] ?? []),
                (bool) ($verification['admin_verified'] ?? false) ? 'yes' : 'no',
            ));
        }

        if (is_array($visibility)) {
            $this->line(sprintf(
                'Visibility: songs %d public / %d private; radios %d/%d public; podcasts %d/%d public.',
                (int) ($visibility['songs_public'] ?? 0),
                (int) ($visibility['songs_private'] ?? 0),
                (int) ($visibility['radios_public'] ?? 0),
                (int) ($visibility['radios_total'] ?? 0),
                (int) ($visibility['podcasts_public'] ?? 0),
                (int) ($visibility['podcasts_total'] ?? 0),
            ));
        }

        if ($consent !== []) {
            if (array_key_exists('would_insert', $consent)) {
                $this->line(sprintf(
                    'Consent: %d logs, %d accepted, %d would be inserted.',
                    (int) ($consent['logs'] ?? 0),
                    (int) ($consent['accepted_logs'] ?? 0),
                    (int) ($consent['would_insert'] ?? 0),
                ));
            } else {
                $this->line(sprintf(
                    'Consent: %d logs, %d accepted, %d new acceptances, %d already present.',
                    (int) ($consent['logs'] ?? 0),
                    (int) ($consent['accepted_logs'] ?? 0),
                    (int) ($consent['inserted'] ?? 0),
                    (int) ($consent['already_present'] ?? 0),
                ));
            }
        }

        if ($tables !== []) {
            $after = array_filter($tables, static fn (array $table): bool => $table['after'] !== null);

            if ($after !== []) {
                $ok = count(array_filter($after, static fn (array $table): bool => $table['verdict'] === 'ok'));

                $this->line(sprintf('Parity: %d/%d tables preserved.', $ok, count($after)));
            }
        }

        if (isset($report['before']['media'])) {
            $this->line(sprintf(
                'Media: %d local paths, %d remote episodes, %d local files missing.',
                (int) $report['before']['media']['local_paths'],
                (int) $report['before']['media']['remote_episodes'],
                (int) $report['before']['media']['missing'],
            ));
        }
    }

    /**
     * @param array<string, int> $counts
     */
    private function formatCounts(array $counts): string
    {
        if ($counts === []) {
            return 'none';
        }

        $parts = [];

        foreach ($counts as $name => $count) {
            $parts[] = sprintf('%s=%d', $name, $count);
        }

        return implode(', ', $parts);
    }
}

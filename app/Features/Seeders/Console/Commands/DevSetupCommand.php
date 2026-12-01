<?php

namespace App\Features\Seeders\Console\Commands;

use App\Features\Seeders\Demo\DemoSeeder;
use App\Features\Seeders\Demo\DemoSummary;
use App\Features\Seeders\Services\DemoMediaInstaller;
use Illuminate\Console\Command;
use Throwable;

class DevSetupCommand extends Command
{
    protected $signature = 'dev:setup {--force : Rebuild without asking for confirmation}';

    protected $description = 'Rebuild the database and seed the demo data';

    public function __construct(
        private readonly DemoMediaInstaller $mediaInstaller,
        private readonly DemoSeeder $demoSeeder,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $environment = $this->laravel->environment();

        if ($environment === 'production') {
            $this->components->error('dev:setup cannot run in production, even with --force.');

            return self::FAILURE;
        }

        if ($environment === 'staging' && !$this->confirmStagingRun()) {
            return self::FAILURE;
        }

        if (!$this->option('force') && !$this->confirmDestructiveRun()) {
            $this->components->info('Cancelled. The database was left untouched.');

            return self::SUCCESS;
        }

        if ($this->call('migrate:fresh', ['--force' => true]) !== self::SUCCESS) {
            $this->components->error('The database could not be rebuilt.');

            return self::FAILURE;
        }

        $this->installDemoMedia();
        $this->demoSeeder->run($this);
        DemoSummary::render($this);

        return self::SUCCESS;
    }

    private function confirmStagingRun(): bool
    {
        if (!$this->option('force')) {
            $this->components->error('The staging environment requires --force.');

            return false;
        }

        $answer = $this->ask('Type "staging" to confirm the rebuild of this staging database');

        if ($answer !== 'staging') {
            $this->components->error('Confirmation failed. The database was left untouched.');

            return false;
        }

        return true;
    }

    private function confirmDestructiveRun(): bool
    {
        $this->components->warn(
            'This will erase the entire database and every demo media file, then rebuild and reseed it.',
        );

        return $this->confirm('Do you want to continue?', false);
    }

    private function installDemoMedia(): void
    {
        try {
            $this->mediaInstaller->install($this);
        } catch (Throwable $e) {
            $this->components->warn(sprintf('Demo media could not be installed: %s', $e->getMessage()));
        }
    }
}

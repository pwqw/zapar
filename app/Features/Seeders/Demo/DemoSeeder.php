<?php

namespace App\Features\Seeders\Demo;

use App\Features\Seeders\Demo\Contracts\DemoFeatureHook;
use App\Features\Seeders\Demo\Hooks\BrandingHook;
use App\Features\Seeders\Demo\Hooks\PromoBannerHook;
use App\Features\Seeders\Demo\Hooks\RemovePlusHook;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

final class DemoSeeder
{
    public function __construct(
        private readonly SettingsSeeder $settingsSeeder,
        private readonly AccountSeeder $accountSeeder,
        private readonly LibrarySeeder $librarySeeder,
        private readonly PodcastSeeder $podcastSeeder,
        private readonly WelcomeSeeder $welcomeSeeder,
        private readonly BrandingHook $brandingHook,
        private readonly PromoBannerHook $promoBannerHook,
        private readonly RemovePlusHook $removePlusHook,
    ) {}

    public function run(Command $command): void
    {
        $this->settingsSeeder->run();
        $this->accountSeeder->run();
        $this->librarySeeder->run($command);
        $this->podcastSeeder->run();
        $this->welcomeSeeder->run();

        foreach ($this->featureHooks() as $hook) {
            $this->runFeatureHook($hook, $command);
        }
    }

    /**
     * @return list<DemoFeatureHook>
     */
    private function featureHooks(): array
    {
        return [$this->brandingHook, $this->promoBannerHook, $this->removePlusHook];
    }

    private function runFeatureHook(DemoFeatureHook $hook, Command $command): void
    {
        $name = Str::headline(Str::beforeLast(class_basename($hook), 'Hook'));

        try {
            if (!$hook->isAvailable()) {
                $command->warn(sprintf('%s is not installed. Skipping its demo content.', $name));

                return;
            }

            $hook->seed();

            $command->info($hook->seededMessage());
        } catch (Throwable $e) {
            $command->warn(sprintf('%s could not be seeded: %s', $name, $e->getMessage()));
        }
    }
}

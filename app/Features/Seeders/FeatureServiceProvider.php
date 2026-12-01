<?php

namespace App\Features\Seeders;

use App\Features\Seeders\Console\Commands\DevSetupCommand;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    protected function bootFeature(): void
    {
        $this->commands([DevSetupCommand::class]);
    }
}

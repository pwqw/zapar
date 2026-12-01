<?php

namespace App\Features\WelcomeMessage;

use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Features\WelcomeMessage\Settings\WelcomeMessageSettingGroup;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    public function slug(): string
    {
        return 'welcome-message';
    }

    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [app(WelcomeMessageSettingGroup::class)];
    }
}

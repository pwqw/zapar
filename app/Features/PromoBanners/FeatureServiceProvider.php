<?php

namespace App\Features\PromoBanners;

use App\Features\PromoBanners\Settings\PromoBannersSettingGroup;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [$this->app->make(PromoBannersSettingGroup::class)];
    }
}

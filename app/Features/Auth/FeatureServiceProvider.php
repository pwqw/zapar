<?php

namespace App\Features\Auth;
use App\Features\Auth\Settings\LegalSettingGroup;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [new LegalSettingGroup()];
    }}

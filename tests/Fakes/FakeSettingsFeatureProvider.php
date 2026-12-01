<?php

namespace Tests\Fakes;

use App\Features\Support\FeatureServiceProvider;
use App\Settings\Contracts\SettingGroup;

class FakeSettingsFeatureProvider extends FeatureServiceProvider
{
    /**
     * @return SettingGroup[]
     */
    protected function settingGroups(): array
    {
        return [new FakeSettingGroup('fake-settings', ['enabled' => false])];
    }
}

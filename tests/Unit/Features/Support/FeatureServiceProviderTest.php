<?php

namespace Tests\Unit\Features\Support;

use App\Services\SettingService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fakes\FakeSettingsFeatureProvider;
use Tests\TestCase;

class FeatureServiceProviderTest extends TestCase
{
    #[Test]
    public function registerSettingGroupsFromTheFeatureHook(): void
    {
        $this->app->register(FakeSettingsFeatureProvider::class);

        $group = app(SettingService::class)->settingGroup('fake-settings');

        self::assertSame(['enabled' => false], $group->read());

        $group->write(['enabled' => true]);

        self::assertSame(['enabled' => true], $group->read());
    }
}

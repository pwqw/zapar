<?php

namespace App\Features\Seeders\Demo\Hooks;

use App\Features\Seeders\Demo\Contracts\DemoFeatureHook;
use App\Services\SettingService;
use App\Settings\SettingGroupRegistry;

final class RemovePlusHook implements DemoFeatureHook
{
    private const string SETTING_GROUP = 'remove-plus';

    /**
     * The documented default: every commercial and attribution surface visible.
     *
     * @var array{
     *     remove_plus: bool,
     *     hide_plus_prompts: bool,
     *     hide_attribution: bool,
     *     hide_sponsorship_bar: bool,
     * }
     */
    private const array VISIBLE_SURFACES = [
        'remove_plus' => false,
        'hide_plus_prompts' => false,
        'hide_attribution' => false,
        'hide_sponsorship_bar' => false,
    ];

    public function __construct(
        private readonly SettingService $settingService,
        private readonly SettingGroupRegistry $settingGroupRegistry,
    ) {}

    public function isAvailable(): bool
    {
        return array_key_exists(self::SETTING_GROUP, $this->settingGroupRegistry->all());
    }

    public function seed(): void
    {
        $this->settingService->updateSettingGroup(self::SETTING_GROUP, self::VISIBLE_SURFACES);
    }

    public function seededMessage(): string
    {
        return 'Remove Plus: seeded reproducible state';
    }
}

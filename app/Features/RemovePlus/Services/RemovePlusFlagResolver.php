<?php

namespace App\Features\RemovePlus\Services;

use App\Features\RemovePlus\Settings\RemovePlusSettingGroup;
use App\Features\Support\Enums\UiSurface;
use App\Features\Support\UiFlagRegistry;

class RemovePlusFlagResolver
{
    private ?array $settings = null;

    public function __construct(
        private readonly RemovePlusSettingGroup $settingGroup,
    ) {}

    /**
     * @return array{
     *     remove_plus: bool,
     *     hide_plus_prompts: bool,
     *     hide_attribution: bool,
     *     hide_sponsorship_bar: bool,
     *     ui: array<string, bool>,
     * }
     */
    public function resolve(): array
    {
        $settings = $this->readSettings();

        return [...$settings, 'ui' => $this->resolveUiFlags($settings)];
    }

    public function customized(): bool
    {
        return in_array(true, $this->readSettings(), true);
    }

    public function applyTo(UiFlagRegistry $registry): void
    {
        foreach ($this->resolveUiFlags($this->readSettings()) as $surface => $visible) {
            $registry->register(UiSurface::from($surface), $visible);
        }
    }

    /**
     * @return array{
     *     remove_plus: bool,
     *     hide_plus_prompts: bool,
     *     hide_attribution: bool,
     *     hide_sponsorship_bar: bool,
     * }
     */
    private function readSettings(): array
    {
        return $this->settings ??= $this->settingGroup->read();
    }

    /**
     * @param array<string, bool> $settings
     *
     * @return array<string, bool>
     */
    private function resolveUiFlags(array $settings): array
    {
        $removePlus = $settings['remove_plus'];

        $flags = [];

        foreach (UiSurface::cases() as $surface) {
            $flags[$surface->value] = !($removePlus || $settings[self::hidingSettingFor($surface)]);
        }

        return $flags;
    }

    /**
     * The setting that hides the surface on its own. The master switch hides all of them.
     */
    private static function hidingSettingFor(UiSurface $surface): string
    {
        return match ($surface) {
            UiSurface::PLUS_UPGRADE, UiSurface::PLUS_EDITION, UiSurface::PLUS_SUPPORT => 'hide_plus_prompts',
            UiSurface::PLUS_ATTRIBUTION, UiSurface::PLUS_RELEASE_NOTICE => 'hide_attribution',
            UiSurface::PLUS_SPONSORSHIP_BAR => 'hide_sponsorship_bar',
        };
    }
}

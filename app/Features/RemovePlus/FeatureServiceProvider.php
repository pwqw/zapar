<?php

namespace App\Features\RemovePlus;

use App\Features\RemovePlus\Services\RemovePlusFlagResolver;
use App\Features\RemovePlus\Settings\RemovePlusSettingGroup;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Features\Support\UiFlagRegistry;
use App\Hooks\Filter;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    public function slug(): string
    {
        return 'remove-plus';
    }

    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [app(RemovePlusSettingGroup::class)];
    }

    protected function bootFeature(): void
    {
        add_filter(Filter::INITIAL_DATA_FETCHED, static function (mixed $data): mixed {
            if (!is_array($data)) {
                return $data;
            }

            $resolver = app(RemovePlusFlagResolver::class);

            $resolver->applyTo(app(UiFlagRegistry::class));

            if (!$resolver->customized()) {
                return $data;
            }

            $data['ui'] = (object) array_merge((array) ($data['ui'] ?? []), $resolver->resolve()['ui']);

            return $data;
        });
    }
}

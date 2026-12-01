<?php

namespace App\Features\Branding;

use App\Features\Branding\Seo\BrandingSeoResolver;
use App\Features\Branding\Settings\BrandingIdentitySettingGroup;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Seo\SeoMetadataRegistry;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    public function slug(): string
    {
        return 'branding';
    }

    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [$this->app->make(BrandingIdentitySettingGroup::class)];
    }

    protected function bootFeature(): void
    {
        parent::bootFeature();

        $this->app->make(SeoMetadataRegistry::class)->register($this->app->make(BrandingSeoResolver::class), 0);
    }
}

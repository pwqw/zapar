<?php

namespace App\Features\EmbeddedPages;

use App\Features\EmbeddedPages\Csp\EmbeddedPagesCsp;
use App\Features\EmbeddedPages\Settings\EmbeddedPagesSettingGroup;
use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    /** @inheritdoc */
    protected function settingGroups(): array
    {
        return [new EmbeddedPagesSettingGroup()];
    }

    /** @inheritdoc */
    public function cspDirectives(CspDirectiveRegistry $registry): void
    {
        $csp = $this->app->make(EmbeddedPagesCsp::class);

        foreach ($csp->directives() as $directive => $sources) {
            $registry->register($this->slug(), $directive, $sources);
        }
    }
}

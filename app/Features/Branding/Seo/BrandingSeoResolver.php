<?php

namespace App\Features\Branding\Seo;

use App\Features\Branding\Services\BrandingIdentityService;
use App\Seo\Contracts\ResolvesSeoMetadata;
use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;

class BrandingSeoResolver implements ResolvesSeoMetadata
{
    public function __construct(
        private readonly BrandingIdentityService $service,
    ) {}

    public function resolve(Request $request): ?SeoMetadata
    {
        if (!$this->service->isCustomized()) {
            return null;
        }

        $identity = $this->service->resolved();
        $name = trim($identity['name']);

        if ($name === '') {
            return null;
        }

        return SeoMetadata::make(
            title: $name,
            description: $identity['description'],
            imageUrl: $identity['share_image'],
            imageAlt: $name,
            siteName: $name,
            twitterCard: 'summary_large_image',
            locale: app()->getLocale(),
        );
    }
}

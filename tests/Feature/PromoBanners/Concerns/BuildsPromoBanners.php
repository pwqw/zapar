<?php

namespace Tests\Feature\PromoBanners\Concerns;

use Illuminate\Support\Str;

trait BuildsPromoBanners
{
    /**
     * A banner in the shape the settings group persists and the admin endpoint accepts.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    protected static function bannerRow(array $overrides = []): array
    {
        return array_merge([
            'id' => (string) Str::ulid(),
            'placement' => 'about_modal',
            'title' => 'Promo banner',
            'body' => 'A short message.',
            'link_url' => 'https://example.com/app',
            'link_label' => null,
            'image' => null,
            'qr_mode' => 'none',
            'qr_image' => null,
            'audience' => 'all',
            'starts_at' => null,
            'ends_at' => null,
            'enabled' => true,
            'dismissible' => true,
        ], $overrides);
    }
}

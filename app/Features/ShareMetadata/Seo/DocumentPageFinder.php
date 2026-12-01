<?php

namespace App\Features\ShareMetadata\Seo;

use App\Settings\SettingGroupRegistry;

final readonly class DocumentPageFinder
{
    public function __construct(
        private SettingGroupRegistry $settingGroupRegistry,
    ) {}

    /**
     * @return array{title: string, slug: string, embed_url: ?string, back_url: ?string}|null
     */
    public function findBySlug(string $slug): ?array
    {
        /** @var array{pages: list<array{title: string, slug: string, embed_url: ?string, back_url: ?string}>} $settings */
        $settings = $this->settingGroupRegistry->all()['embedded-pages']->read();

        return collect($settings['pages'])->first(static fn (array $page): bool => $page['slug'] === $slug);
    }
}

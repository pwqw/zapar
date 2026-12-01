<?php

namespace App\Values\Seo;

final readonly class SeoMetadata
{
    private function __construct(
        public ?string $title,
        public ?string $description,
        public ?string $canonicalPath,
        public ?string $imageUrl,
        public ?string $imageAlt,
        public string $type,
        public ?string $siteName,
        public ?string $twitterCard,
        public bool $indexable,
        public ?string $locale,
    ) {}

    public static function make(
        ?string $title = null,
        ?string $description = null,
        ?string $canonicalPath = null,
        ?string $imageUrl = null,
        ?string $imageAlt = null,
        string $type = 'website',
        ?string $siteName = null,
        ?string $twitterCard = null,
        bool $indexable = true,
        ?string $locale = null,
    ): self {
        return new self(
            title: $title,
            description: $description,
            canonicalPath: $canonicalPath,
            imageUrl: $imageUrl,
            imageAlt: $imageAlt,
            type: $type,
            siteName: $siteName,
            twitterCard: $twitterCard,
            indexable: $indexable,
            locale: $locale,
        );
    }
}

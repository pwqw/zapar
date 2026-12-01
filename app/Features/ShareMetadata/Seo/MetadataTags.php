<?php

namespace App\Features\ShareMetadata\Seo;

use App\Values\Seo\SeoMetadata;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @phpstan-type BrandIdentity array{
 *     name: string,
 *     description: string,
 *     logo: ?string,
 *     cover: ?string,
 *     favicon: string,
 *     favicon_type: string,
 *     share_image: string,
 *     accent_color: ?string,
 *     has_custom: array{logo: bool, cover: bool, favicon: bool, share_image: bool},
 * }
 */
final readonly class MetadataTags
{
    /**
     * @param BrandIdentity $brand
     */
    public function generic(ResourcePath $path, array $brand): SeoMetadata
    {
        return SeoMetadata::make(
            title: $brand['name'],
            description: $brand['description'],
            canonicalPath: $path->canonicalPath,
            imageUrl: $this->absoluteImage($brand['share_image']),
            imageAlt: $brand['name'],
            siteName: $brand['name'],
            locale: app()->getLocale(),
            indexable: false,
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    public function indexable(
        ResourcePath $path,
        array $brand,
        string $title,
        string $description,
        ?string $image,
        string $type,
    ): SeoMetadata {
        [$imageAlt, $twitterCard] = $image === null ? [null, 'summary'] : [$title, 'summary_large_image'];

        return SeoMetadata::make(
            title: $title,
            description: $description,
            canonicalPath: $path->canonicalPath,
            imageUrl: $image,
            imageAlt: $imageAlt,
            type: $type,
            siteName: $brand['name'],
            twitterCard: $twitterCard,
            locale: app()->getLocale(),
        );
    }

    /**
     * @param list<?string> $candidates
     * @param BrandIdentity $brand
     */
    public function firstDescription(array $candidates, array $brand): string
    {
        $description = collect($candidates)->map(self::plainText(...))->first(
            static fn (?string $candidate): bool => $candidate !== null,
        );

        return $description ?? $brand['description'];
    }

    /**
     * @param BrandIdentity $brand
     */
    public function image(?string $candidate, array $brand): ?string
    {
        $resolved = URL::isValidUrl((string) $candidate) ? $candidate : image_storage_url($candidate);

        return $this->absoluteImage($resolved) ?? $this->absoluteImage($brand['share_image']);
    }

    private static function plainText(?string $value): ?string
    {
        $text = trim((string) preg_replace(
            '/\s+/',
            ' ',
            html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5),
        ));

        return $text === '' ? null : Str::limit($text, 200);
    }

    private function absoluteImage(?string $url): ?string
    {
        return URL::isValidUrl((string) $url) ? $url : null;
    }
}

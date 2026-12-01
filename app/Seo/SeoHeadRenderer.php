<?php

namespace App\Seo;

use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class SeoHeadRenderer
{
    private bool $metadataResolved = false;

    private ?SeoMetadata $resolvedMetadata = null;

    public function __construct(
        private readonly SeoMetadataRegistry $seoMetadataRegistry,
        private readonly CanonicalUrlBuilder $canonicalUrlBuilder,
    ) {}

    public function title(Request $request, string $fallback): string
    {
        $metadata = $this->metadataFor($request);

        if (!$metadata?->indexable || $metadata->title === null) {
            return $fallback;
        }

        return $metadata->title;
    }

    public function head(Request $request): string
    {
        $metadata = $this->metadataFor($request);

        if (!$metadata) {
            return $this->descriptionTag(__('app.tagline'));
        }

        if (!$metadata->indexable) {
            return implode("\n", [
                '<meta name="robots" content="noindex, follow">',
                $this->descriptionTag(__('app.tagline')),
            ]);
        }

        $canonical = $this->canonicalUrlBuilder->forPath($metadata->canonicalPath);
        $image = $metadata->imageUrl === null ? null : URL::to($metadata->imageUrl);

        $tags = [$this->descriptionTag($metadata->description ?? __('app.tagline'))];

        if ($canonical !== null) {
            $tags[] = sprintf('<link rel="canonical" href="%s">', e($canonical));
        }

        if ($metadata->title === null && $metadata->description === null && $image === null) {
            return implode("\n", $tags);
        }

        return implode("\n", [
            ...$tags,
            ...$this->tagsFor($metadata, $canonical, $image),
        ]);
    }

    /**
     * @return list<string>
     */
    private function tagsFor(SeoMetadata $metadata, ?string $canonical, ?string $image): array
    {
        $propertyValues = [
            'og:type' => $metadata->type,
            'og:title' => $metadata->title,
            'og:description' => $metadata->description,
            'og:url' => $canonical,
            'og:image' => $image,
            'og:image:alt' => $metadata->imageAlt,
            'og:site_name' => $metadata->siteName,
            'og:locale' => $metadata->locale,
        ];

        $nameValues = [
            'twitter:card' => $metadata->twitterCard,
            'twitter:title' => $metadata->title,
            'twitter:description' => $metadata->description,
            'twitter:image' => $image,
            'twitter:image:alt' => $metadata->imageAlt,
        ];

        return [
            ...$this->metaTags('property', $propertyValues),
            ...$this->metaTags('name', $nameValues),
        ];
    }

    /**
     * @param array<string, ?string> $values
     *
     * @return list<string>
     */
    private function metaTags(string $attribute, array $values): array
    {
        $tags = [];

        foreach ($values as $name => $value) {
            if ($value === null) {
                continue;
            }

            $tags[] = sprintf('<meta %s="%s" content="%s">', $attribute, $name, e($value));
        }

        return $tags;
    }

    private function metadataFor(Request $request): ?SeoMetadata
    {
        if (!$this->metadataResolved) {
            $this->resolvedMetadata = $this->seoMetadataRegistry->resolveFor($request);
            $this->metadataResolved = true;
        }

        return $this->resolvedMetadata;
    }

    private function descriptionTag(string $description): string
    {
        return sprintf('<meta name="description" content="%s">', e($description));
    }
}

<?php

namespace App\Features\ShareMetadata\Seo;

use Illuminate\Http\Request;

final readonly class ResourcePath
{
    private const array ALBUM_TABS = ['songs', 'other-albums', 'information'];

    private const array ARTIST_TABS = ['songs', 'albums', 'information', 'events'];

    private function __construct(
        public ResourceType $type,
        public string $identifier,
        public string $canonicalPath,
    ) {}

    public static function fromRequest(Request $request): ?self
    {
        return self::parse($request->path());
    }

    public static function parse(string $path): ?self
    {
        $segments = array_values(array_filter(
            explode('/', trim($path, '/')),
            static fn (string $segment): bool => $segment !== '',
        ));

        if (count($segments) === 3 && $segments[0] === 'radio' && $segments[1] === 'stations') {
            return new self(ResourceType::RADIO_STATION, $segments[2], sprintf('radio/stations/%s', $segments[2]));
        }

        if (count($segments) < 2 || count($segments) > 3) {
            return null;
        }

        [$collection, $identifier] = $segments;
        $tab = $segments[2] ?? null;
        $type = match ($collection) {
            'songs' => $tab === null ? ResourceType::SONG : null,
            'albums' => self::withAllowedTab($tab, self::ALBUM_TABS, ResourceType::ALBUM),
            'artists' => self::withAllowedTab($tab, self::ARTIST_TABS, ResourceType::ARTIST),
            'playlists' => $tab === null ? ResourceType::PLAYLIST : null,
            'podcasts' => $tab === null ? ResourceType::PODCAST : null,
            'episodes' => $tab === null ? ResourceType::EPISODE : null,
            'document' => $tab === null ? ResourceType::DOCUMENT : null,
            default => null,
        };

        if ($type === null) {
            return null;
        }

        return new self($type, $identifier, sprintf('%s/%s', $collection, $identifier));
    }

    /**
     * @param list<string> $allowedTabs
     */
    private static function withAllowedTab(?string $tab, array $allowedTabs, ResourceType $type): ?ResourceType
    {
        return $tab === null || in_array($tab, $allowedTabs, true) ? $type : null;
    }
}

<?php

namespace App\Features\ShareMetadata\Seo;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Podcast;
use App\Models\RadioStation;
use App\Models\Song;
use App\Seo\PublicResourceRegistry;
use App\Values\Seo\SeoMetadata;

/**
 * @phpstan-import-type BrandIdentity from MetadataTags
 */
final readonly class ShareableMetadataBuilder
{
    public function __construct(
        private PublicResourceRegistry $publicResourceRegistry,
        private DocumentPageFinder $documentPageFinder,
        private MetadataTags $metadataTags,
    ) {}

    /**
     * @param BrandIdentity $brand
     */
    public function for(ResourcePath $path, array $brand): SeoMetadata
    {
        return match ($path->type) {
            ResourceType::SONG => $this->forSong($path, $brand),
            ResourceType::ALBUM => $this->forAlbum($path, $brand),
            ResourceType::ARTIST => $this->forArtist($path, $brand),
            ResourceType::PODCAST => $this->forPodcast($path, $brand),
            ResourceType::EPISODE => $this->forEpisode($path, $brand),
            ResourceType::RADIO_STATION => $this->forRadioStation($path, $brand),
            ResourceType::DOCUMENT => $this->forDocument($path, $brand),
            ResourceType::PLAYLIST => $this->metadataTags->generic($path, $brand),
        };
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forSong(ResourcePath $path, array $brand): SeoMetadata
    {
        $song = $this->publicResourceRegistry->findPublic(ResourceType::SONG->value, $path->identifier);

        if (!$song instanceof Song || $song->isEpisode()) {
            return $this->metadataTags->generic($path, $brand);
        }

        $artistName = trim((string) $song->artist_name);
        $title = $artistName === '' ? $song->title : sprintf('%s — %s', $song->title, $artistName);

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $title,
            description: $this->metadataTags->firstDescription([
                $song->album?->description,
                $song->artist?->description,
            ], $brand),
            image: $this->metadataTags->image($song->album?->cover, $brand),
            type: 'music.song',
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forAlbum(ResourcePath $path, array $brand): SeoMetadata
    {
        $album = $this->publicResourceRegistry->findPublic(ResourceType::ALBUM->value, $path->identifier);

        if (!$album instanceof Album) {
            return $this->metadataTags->generic($path, $brand);
        }

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $album->name,
            description: $this->metadataTags->firstDescription([
                $album->description,
                $album->artist->description,
            ], $brand),
            image: $this->metadataTags->image($album->cover ?: $album->small_cover, $brand),
            type: 'music.album',
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forArtist(ResourcePath $path, array $brand): SeoMetadata
    {
        $artist = $this->publicResourceRegistry->findPublic(ResourceType::ARTIST->value, $path->identifier);

        if (!$artist instanceof Artist) {
            return $this->metadataTags->generic($path, $brand);
        }

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $artist->name,
            description: $this->metadataTags->firstDescription([$artist->description], $brand),
            image: $this->metadataTags->image($artist->image ?: $artist->album_cover, $brand),
            type: 'music.musician',
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forPodcast(ResourcePath $path, array $brand): SeoMetadata
    {
        $podcast = $this->publicResourceRegistry->findPublic(ResourceType::PODCAST->value, $path->identifier);

        if (!$podcast instanceof Podcast) {
            return $this->metadataTags->generic($path, $brand);
        }

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $podcast->title,
            description: $this->metadataTags->firstDescription([$podcast->description], $brand),
            image: $this->metadataTags->image($podcast->image, $brand),
            type: 'article',
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forEpisode(ResourcePath $path, array $brand): SeoMetadata
    {
        $episode = $this->publicResourceRegistry->findPublic(ResourceType::EPISODE->value, $path->identifier);

        if (!$episode instanceof Song || !$episode->isEpisode()) {
            return $this->metadataTags->generic($path, $brand);
        }

        $podcastTitle = trim((string) $episode->podcast?->title);
        $title = $podcastTitle === '' ? $episode->title : sprintf('%s — %s', $episode->title, $podcastTitle);

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $title,
            description: $this->metadataTags->firstDescription([
                $episode->episode_metadata?->description,
                $episode->podcast?->description,
            ], $brand),
            image: $this->metadataTags->image($episode->episode_metadata->image ?? $episode->podcast?->image, $brand),
            type: 'article',
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forRadioStation(ResourcePath $path, array $brand): SeoMetadata
    {
        $station = $this->publicResourceRegistry->findPublic(ResourceType::RADIO_STATION->value, $path->identifier);

        if (!$station instanceof RadioStation) {
            return $this->metadataTags->generic($path, $brand);
        }

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $station->name,
            description: $this->metadataTags->firstDescription([$station->description], $brand),
            image: $this->metadataTags->image($station->logo, $brand),
            type: 'music.radio_station',
        );
    }

    /**
     * @param BrandIdentity $brand
     */
    private function forDocument(ResourcePath $path, array $brand): SeoMetadata
    {
        $page = $this->documentPageFinder->findBySlug($path->identifier);

        if ($page === null) {
            return $this->metadataTags->generic($path, $brand);
        }

        return $this->metadataTags->indexable(
            path: $path,
            brand: $brand,
            title: $page['title'],
            description: $brand['description'],
            image: $this->metadataTags->image($brand['share_image'], $brand),
            type: 'article',
        );
    }
}

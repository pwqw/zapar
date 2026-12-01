<?php

namespace App\Features\ShareMetadata\Seo;

use App\Models\Podcast;
use App\Models\RadioStation;
use App\Models\Song;
use App\Repositories\AlbumRepository;
use App\Repositories\ArtistRepository;
use App\Repositories\PlaylistRepository;
use App\Repositories\PodcastRepository;
use App\Repositories\RadioStationRepository;
use App\Repositories\SongRepository;

final readonly class ResourceExistence
{
    public function __construct(
        private SongRepository $songRepository,
        private AlbumRepository $albumRepository,
        private ArtistRepository $artistRepository,
        private PlaylistRepository $playlistRepository,
        private PodcastRepository $podcastRepository,
        private RadioStationRepository $radioStationRepository,
        private DocumentPageFinder $documentPageFinder,
    ) {}

    public function exists(ResourcePath $path): bool
    {
        return match ($path->type) {
            ResourceType::SONG => $this->songRepository->findOneBy(['id' => $path->identifier]) !== null,
            ResourceType::ALBUM => $this->albumRepository->findOneBy(['id' => $path->identifier]) !== null,
            ResourceType::ARTIST => $this->artistRepository->findOneBy(['id' => $path->identifier]) !== null,
            ResourceType::PLAYLIST => $this->playlistRepository->findOneBy(['id' => $path->identifier]) !== null,
            ResourceType::PODCAST => $this->findPodcast($path->identifier) !== null,
            ResourceType::EPISODE => $this->findEpisode($path->identifier) !== null,
            ResourceType::RADIO_STATION => $this->radioStationRepository->findOneBy(['id' => $path->identifier])
                !== null,
            ResourceType::DOCUMENT => $this->documentPageFinder->findBySlug($path->identifier) !== null,
        };
    }

    public function findPodcast(string $id): ?Podcast
    {
        $podcast = $this->podcastRepository->findOneBy(['id' => $id]);

        return $podcast instanceof Podcast ? $podcast : null;
    }

    public function findEpisode(string $id): ?Song
    {
        $song = $this->songRepository->findOneBy(['id' => $id]);

        return $song instanceof Song && $song->isEpisode() ? $song : null;
    }

    public function findPublicRadioStation(string $id): ?RadioStation
    {
        $station = $this->radioStationRepository->findOneBy(['id' => $id, 'is_public' => true]);

        return $station instanceof RadioStation ? $station : null;
    }
}

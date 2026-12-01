<?php

namespace App\Features\Encyclopedia\Services;

use App\Features\Encyclopedia\Enums\EntityType;
use App\Features\Encyclopedia\Enums\Provider;
use App\Features\Encyclopedia\Exceptions\EntityNotEligibleException;
use App\Features\Encyclopedia\Exceptions\ProviderFailedException;
use App\Features\Encyclopedia\Exceptions\ProviderNotConfiguredException;
use App\Features\Encyclopedia\Models\EncyclopediaEntry;
use App\Features\Encyclopedia\Repositories\EncyclopediaEntryRepository;
use App\Features\Encyclopedia\Values\EntryData;
use App\Models\Album;
use App\Models\Artist;
use App\Services\Contracts\Encyclopedia;
use App\Services\Image\ImageStorage;
use App\Services\Integrations\NullEncyclopedia;
use App\Values\Album\AlbumInformation;
use App\Values\Artist\ArtistInformation;
use Illuminate\Support\Facades\Log;
use Throwable;

class EncyclopediaEntryService
{
    public function __construct(
        private readonly Encyclopedia $encyclopedia,
        private readonly EncyclopediaEntryRepository $repository,
        private readonly EncyclopediaInformationAdapter $adapter,
        private readonly EncyclopediaImageDownloader $imageDownloader,
        private readonly ImageStorage $imageStorage,
    ) {}

    public function isProviderConfigured(): bool
    {
        return !$this->encyclopedia instanceof NullEncyclopedia;
    }

    public function isEligible(Artist|Album $entity): bool
    {
        return $entity instanceof Artist ? $this->isArtistEligible($entity) : $this->isAlbumEligible($entity);
    }

    public function entryFor(Artist|Album $entity): ?EncyclopediaEntry
    {
        return $this->findFreshestEntry($entity);
    }

    public function load(Artist|Album $entity): ?EncyclopediaEntry
    {
        $provider = Provider::detect($this->encyclopedia) ?? throw new ProviderNotConfiguredException();

        throw_unless($this->isEligible($entity), EntityNotEligibleException::class);

        $stored = $this->findFreshestEntry($entity);

        if ($stored) {
            return $stored;
        }

        $data = $this->fetchEntryData($entity, $provider);

        if ($data === null || $data->text === '') {
            return null;
        }

        return $this->store($entity, $data);
    }

    public function clear(Artist|Album $entity): void
    {
        $entry = $this->repository->findFor(EntityType::of($entity), $entity->id);

        $this->deleteEntry($entry);
    }

    /**
     * @return array{
     *     text: string,
     *     source_url: ?string,
     *     source_name: string,
     *     provider: string,
     *     image_url: ?string,
     *     tracks: array<int, array{title: string, duration: int|null}>,
     *     fetched_at: string,
     * }
     */
    public function presentEntry(EncyclopediaEntry $entry): array
    {
        $provider = Provider::from($entry->provider);

        return [
            'text' => $entry->text,
            'source_url' => $entry->source_url,
            'source_name' => $provider->label(),
            'provider' => $provider->value,
            'image_url' => image_storage_url($entry->image_file),
            'tracks' => $entry->tracks ?? [],
            'fetched_at' => $entry->fetched_at->toIso8601String(),
        ];
    }

    private function isArtistEligible(Artist $artist): bool
    {
        return trim($artist->name) !== '' && $artist->is_standard;
    }

    private function isAlbumEligible(Album $album): bool
    {
        return trim((string) $album->name) !== '' && !$album->is_unknown && $album->artist->is_standard;
    }

    private function fetchEntryData(Artist|Album $entity, Provider $provider): ?EntryData
    {
        $information = $this->fetchInformation($entity);

        return $information ? $this->adapter->toEntryData($information, $provider) : null;
    }

    private function findFreshestEntry(Artist|Album $entity): ?EncyclopediaEntry
    {
        $entry = $this->repository->findFor(EntityType::of($entity), $entity->id);

        if (!$entry) {
            return null;
        }

        if ($entry->entity_name === $entity->name) {
            return $entry;
        }

        $this->deleteEntry($entry);

        return null;
    }

    private function fetchInformation(Artist|Album $entity): ArtistInformation|AlbumInformation|null
    {
        try {
            return $entity instanceof Artist
                ? $this->encyclopedia->getArtistInformation($entity)
                : $this->encyclopedia->getAlbumInformation($entity);
        } catch (Throwable $e) {
            Log::error('Encyclopedia provider request failed.', ['exception' => $e]);

            throw new ProviderFailedException($e);
        }
    }

    private function store(Artist|Album $entity, EntryData $data): EncyclopediaEntry
    {
        $imageFile = $this->imageDownloader->download($data->imageUrl);

        return EncyclopediaEntry::query()->create([
            'entity_type' => EntityType::of($entity)->value,
            'entity_id' => $entity->id,
            'entity_name' => $entity->name,
            'text' => $data->text,
            'source_url' => $data->sourceUrl,
            'provider' => $data->provider->value,
            'image_file' => $imageFile,
            'tracks' => $data->tracks ?: null,
            'fetched_at' => now(),
        ]);
    }

    private function deleteEntry(?EncyclopediaEntry $entry): void
    {
        $this->imageStorage->delete($entry?->image_file);
        $entry?->delete();
    }
}

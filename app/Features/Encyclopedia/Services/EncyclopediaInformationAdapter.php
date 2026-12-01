<?php

namespace App\Features\Encyclopedia\Services;

use App\Features\Encyclopedia\Enums\Provider;
use App\Features\Encyclopedia\Values\EntryData;
use App\Values\Album\AlbumInformation;
use App\Values\Artist\ArtistInformation;
use Illuminate\Support\Arr;

class EncyclopediaInformationAdapter
{
    public function toEntryData(ArtistInformation|AlbumInformation $information, Provider $provider): EntryData
    {
        return $information instanceof ArtistInformation
            ? $this->fromArtistInformation($information, $provider)
            : $this->fromAlbumInformation($information, $provider);
    }

    private function fromArtistInformation(ArtistInformation $information, Provider $provider): EntryData
    {
        return EntryData::make(
            text: $this->preferFullText($information->bio),
            sourceUrl: $information->url,
            provider: $provider,
            imageUrl: $information->image,
        );
    }

    private function fromAlbumInformation(AlbumInformation $information, Provider $provider): EntryData
    {
        return EntryData::make(
            text: $this->preferFullText($information->wiki),
            sourceUrl: $information->url,
            provider: $provider,
            imageUrl: $information->cover,
            tracks: collect($information->tracks)->map(static function (array $track): array {
                $length = Arr::get($track, 'length');

                return [
                    'title' => (string) Arr::get($track, 'title'),
                    'duration' => is_numeric($length) ? (int) $length : null,
                ];
            })->values()->all(),
        );
    }

    /**
     * @param array{summary: string, full: string} $text
     */
    private function preferFullText(array $text): string
    {
        $full = trim($text['full']);

        return $full !== '' ? $full : trim($text['summary']);
    }
}

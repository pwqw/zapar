<?php

namespace App\Features\Encyclopedia\Enums;

use App\Services\Contracts\Encyclopedia;
use App\Services\Integrations\LastfmService;
use App\Services\Integrations\MusicBrainzService;

enum Provider: string
{
    case LASTFM = 'lastfm';
    case MUSICBRAINZ = 'musicbrainz';
    case SPOTIFY = 'spotify';

    public function label(): string
    {
        return match ($this) {
            self::LASTFM => 'Last.fm',
            self::MUSICBRAINZ => 'MusicBrainz',
            self::SPOTIFY => 'Spotify',
        };
    }

    public static function detect(Encyclopedia $encyclopedia): ?self
    {
        return match (true) {
            $encyclopedia instanceof LastfmService => self::LASTFM,
            $encyclopedia instanceof MusicBrainzService => self::MUSICBRAINZ,
            default => null,
        };
    }
}

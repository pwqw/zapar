<?php

namespace App\Features\Encyclopedia\Enums;

use App\Models\Album;
use App\Models\Artist;

enum EntityType: string
{
    case ARTIST = 'artist';
    case ALBUM = 'album';

    public static function of(Artist|Album $entity): self
    {
        return $entity instanceof Artist ? self::ARTIST : self::ALBUM;
    }
}

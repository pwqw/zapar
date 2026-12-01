<?php

namespace App\Features\ShareMetadata\Seo;

enum ResourceType: string
{
    case SONG = 'song';
    case ALBUM = 'album';
    case ARTIST = 'artist';
    case PLAYLIST = 'playlist';
    case PODCAST = 'podcast';
    case EPISODE = 'episode';
    case RADIO_STATION = 'radio-station';
    case DOCUMENT = 'document';
}

<?php

namespace App\Exceptions;

use InvalidArgumentException;

class PlaylistBothSongsAndRulesProvidedException extends InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(__('app.playlist_both_songs_and_rules'));
    }
}

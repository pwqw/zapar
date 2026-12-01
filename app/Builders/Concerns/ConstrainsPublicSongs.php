<?php

namespace App\Builders\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait ConstrainsPublicSongs
{
    private static function publicSongConstraint(Builder $query): Builder
    {
        return $query->where('songs.is_public', true);
    }
}

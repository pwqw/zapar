<?php

namespace App\Builders\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasArtistShareability
{
    use ConstrainsPublicSongs;

    public function whereHasPublicSongs(): self
    {
        return $this->where(static function (Builder $artist): void {
            $artist->whereHas('songs', self::publicSongConstraint(...))->orWhereHas(
                'albums.songs',
                self::publicSongConstraint(...),
            );
        });
    }

    public function withShareability(): self
    {
        return $this->withExists([
            'songs as has_public_songs' => self::publicSongConstraint(...),
            'albums as has_public_album_songs' => static fn (Builder $albums): Builder => $albums->whereHas(
                'songs',
                self::publicSongConstraint(...),
            ),
        ]);
    }
}

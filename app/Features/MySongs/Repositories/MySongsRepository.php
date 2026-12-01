<?php

namespace App\Features\MySongs\Repositories;

use App\Enums\PlayableType;
use App\Models\Song;
use App\Models\User;
use App\Repositories\Contracts\PaginationStrategy;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Collection;

class MySongsRepository
{
    private const int MAX_QUEUE_SIZE = 500;

    /**
     * @param array<int, string> $sortColumns
     */
    public function paginate(
        User $user,
        array $sortColumns,
        string $sortDirection,
        PaginationStrategy $strategy,
    ): Paginator|CursorPaginator {
        $query = Song::query(type: PlayableType::SONG, user: $user)
            ->withUserContext()
            ->whereBelongsTo($user, 'owner')
            ->sort($sortColumns, $sortDirection);

        return $strategy->apply($query, 'songs.id', 50);
    }

    /** @return array{song_count: int, song_length: int} */
    public function summary(User $user): array
    {
        $query = Song::query(type: PlayableType::SONG, user: $user)->accessible()->whereBelongsTo($user, 'owner');

        return [
            'song_count' => (int) (clone $query)->count(),
            'song_length' => (int) (clone $query)->sum('songs.length'),
        ];
    }

    /**
     * @param array<int, string> $sortColumns
     * @return Collection<int, Song>
     */
    public function queue(User $user, array $sortColumns, string $sortDirection, int $limit): Collection
    {
        return Song::query(type: PlayableType::SONG, user: $user)
            ->withUserContext()
            ->whereNotHidden()
            ->whereBelongsTo($user, 'owner')
            ->sort($sortColumns, $sortDirection)
            ->limit(min($limit, self::MAX_QUEUE_SIZE))
            ->get();
    }

    /** @return Collection<int, Song> */
    public function randomQueue(User $user, int $limit): Collection
    {
        return Song::query(type: PlayableType::SONG, user: $user)
            ->withUserContext()
            ->whereNotHidden()
            ->whereBelongsTo($user, 'owner')
            ->inRandomOrder()
            ->limit(min($limit, self::MAX_QUEUE_SIZE))
            ->get();
    }
}

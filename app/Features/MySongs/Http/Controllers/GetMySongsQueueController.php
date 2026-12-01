<?php

namespace App\Features\MySongs\Http\Controllers;

use App\Features\MySongs\Http\Requests\QueueMySongsRequest;
use App\Features\MySongs\Repositories\MySongsRepository;
use App\Http\Controllers\Controller;
use App\Http\Resources\SongResource;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class GetMySongsQueueController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly MySongsRepository $repository,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(QueueMySongsRequest $request)
    {
        $limit = (int) ($request->limit ?? 500);

        $songs = $request->order === 'rand'
            ? $this->repository->randomQueue($this->user, $limit)
            : $this->repository->queue($this->user, explode(',', $request->sort), $request->order ?: 'asc', $limit);

        return SongResource::collection($songs);
    }
}

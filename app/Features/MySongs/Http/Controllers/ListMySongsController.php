<?php

namespace App\Features\MySongs\Http\Controllers;

use App\Features\MySongs\Repositories\MySongsRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\CursorPaginatedListRequest;
use App\Http\Resources\SongResource;
use App\Models\User;
use App\Repositories\Pagination\PaginationStrategyResolver;
use Illuminate\Contracts\Auth\Authenticatable;

class ListMySongsController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly MySongsRepository $repository,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(CursorPaginatedListRequest $request)
    {
        return SongResource::collection($this->repository->paginate(
            $this->user,
            $request->sort ? explode(',', $request->sort) : ['songs.title_sort'],
            $request->order ?: 'asc',
            PaginationStrategyResolver::resolve($request),
        ));
    }
}

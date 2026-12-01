<?php

namespace App\Features\MySongs\Http\Controllers;

use App\Features\MySongs\Repositories\MySongsRepository;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class GetMySongsSummaryController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly MySongsRepository $repository,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke()
    {
        return response()->json($this->repository->summary($this->user));
    }
}

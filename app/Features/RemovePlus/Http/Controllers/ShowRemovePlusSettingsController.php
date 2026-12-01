<?php

namespace App\Features\RemovePlus\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\RemovePlus\Services\RemovePlusFlagResolver;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ShowRemovePlusSettingsController extends Controller
{
    /** @param User|null $user */
    public function __construct(
        private readonly RemovePlusFlagResolver $resolver,
        private readonly ?Authenticatable $user,
    ) {}

    public function __invoke(): JsonResponse
    {
        abort_unless($this->user?->can(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        return response()->json($this->resolver->resolve());
    }
}

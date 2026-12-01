<?php

namespace App\Features\RemovePlus\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\RemovePlus\Http\Requests\UpdateRemovePlusSettingsRequest;
use App\Features\RemovePlus\Services\RemovePlusFlagResolver;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UpdateRemovePlusSettingsController extends Controller
{
    /** @param User|null $user */
    public function __construct(
        private readonly SettingService $settingService,
        private readonly RemovePlusFlagResolver $resolver,
        private readonly ?Authenticatable $user,
    ) {}

    public function __invoke(UpdateRemovePlusSettingsRequest $request): JsonResponse
    {
        abort_unless($this->user?->can(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $this->settingService->updateSettingGroup('remove-plus', $request->validated());

        return response()->json($this->resolver->resolve());
    }
}

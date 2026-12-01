<?php

namespace App\Features\Auth\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\Auth\Http\Requests\UpdateLegalSettingsRequest;
use App\Features\Auth\Services\ConsentService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UpdateLegalSettingsController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly SettingService $settingService,
        private readonly ConsentService $consentService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(UpdateLegalSettingsRequest $request): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $this->settingService->updateSettingGroup('legal', $request->validated());

        $configuration = $this->consentService->configuration();

        return response()->json([
            'settings' => $this->settingService->settingGroup('legal')->read(),
            'effective' => $configuration->toArray(),
            'configured' => $configuration->isConfigured(),
        ]);
    }
}

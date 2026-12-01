<?php

namespace App\Features\WelcomeMessage\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\WelcomeMessage\Http\Requests\UpdateWelcomeMessageRequest;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UpdateWelcomeMessageController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly SettingService $settingService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(UpdateWelcomeMessageRequest $request): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $settings = $this->settingService->updateSettingGroup('welcome-message', $request->validated());

        return response()->json($settings);
    }
}

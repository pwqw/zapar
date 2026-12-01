<?php

namespace App\Features\EmbeddedPages\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\EmbeddedPages\Http\Requests\UpdateEmbeddedPagesRequest;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UpdateEmbeddedPagesSettingsController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly SettingService $settingService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(UpdateEmbeddedPagesRequest $request): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $settings = $this->settingService->updateSettingGroup('embedded-pages', $request->validated());

        return response()->json($settings['pages']);
    }
}

<?php

namespace App\Features\PromoBanners\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ShowPromoBannersSettingsController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly SettingService $settingService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        return response()->json($this->settingService->settingGroup('promo-banners')->read());
    }
}

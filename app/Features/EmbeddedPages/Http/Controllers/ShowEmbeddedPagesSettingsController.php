<?php

namespace App\Features\EmbeddedPages\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ShowEmbeddedPagesSettingsController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly SettingService $settingService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        return response()->json($this->settingService->settingGroup('embedded-pages')->read()['pages']);
    }
}

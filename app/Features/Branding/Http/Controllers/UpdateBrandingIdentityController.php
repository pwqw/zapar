<?php

namespace App\Features\Branding\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\Branding\Http\Requests\UpdateBrandingIdentityRequest;
use App\Features\Branding\Services\BrandingIdentityService;
use App\Features\Branding\Settings\BrandingIdentitySettingGroup;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Response;

class UpdateBrandingIdentityController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly Authenticatable $user,
        private readonly BrandingIdentityService $service,
        private readonly BrandingIdentitySettingGroup $settingGroup,
    ) {}

    public function __invoke(UpdateBrandingIdentityRequest $request)
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $this->settingGroup->write($request->validated());

        return response()->json($this->service->resolved());
    }
}

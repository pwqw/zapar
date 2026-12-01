<?php

namespace App\Features\PromoBanners\Http\Controllers;

use App\Enums\Acl\Permission;
use App\Features\PromoBanners\Http\Requests\UpdatePromoBannersRequest;
use App\Features\PromoBanners\Services\PromoBannerWriter;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UpdatePromoBannersSettingsController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly PromoBannerWriter $writer,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(UpdatePromoBannersRequest $request): JsonResponse
    {
        abort_unless($this->user->hasPermissionTo(Permission::MANAGE_SETTINGS), Response::HTTP_FORBIDDEN);

        $validated = $request->validated();
        $rows = $validated['banners'] ?? [];

        return response()->json($this->writer->replace(is_array($rows) ? $rows : []));
    }
}

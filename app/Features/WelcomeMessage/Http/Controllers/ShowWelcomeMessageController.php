<?php

namespace App\Features\WelcomeMessage\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class ShowWelcomeMessageController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    public function __invoke(): JsonResponse
    {
        return response()->json($this->settingService->settingGroup('welcome-message')->read());
    }
}

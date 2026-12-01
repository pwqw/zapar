<?php

namespace App\Http\Controllers\SSO;

use App\Attributes\RequiresPlus;
use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleSsoService;
use Illuminate\Http\Request;

#[RequiresPlus]
class GoogleCallbackController extends Controller
{
    public function __invoke(Request $request, GoogleSsoService $ssoService)
    {
        abort_unless(sso_google_configured(), 404);

        return $ssoService->handleCallback($request);
    }
}

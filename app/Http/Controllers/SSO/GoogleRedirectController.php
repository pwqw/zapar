<?php

namespace App\Http\Controllers\SSO;

use App\Attributes\RequiresPlus;
use App\Http\Controllers\Controller;
use App\Services\Auth\SsoSessionStore;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;

#[RequiresPlus]
class GoogleRedirectController extends Controller
{
    public function __invoke(Request $request, SsoSessionStore $sessionStore)
    {
        abort_unless(sso_google_configured(), 404);

        $sessionStore->rememberDestination($request);

        $driver = Socialite::driver('google');
        $hostedDomain = config('services.google.hd');

        if (is_string($hostedDomain) && $hostedDomain !== '' && $driver instanceof AbstractProvider) {
            $driver->with(['hd' => $hostedDomain]);
        }

        return $driver->redirect();
    }
}

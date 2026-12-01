<?php

namespace App\Http\Controllers\SSO;

use App\Attributes\RequiresPlus;
use App\Http\Controllers\Controller;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\SsoUserProvisioner;
use App\Values\User\SsoUser;
use Laravel\Socialite\Facades\Socialite;

#[RequiresPlus]
class OpenIDConnectCallbackController extends Controller
{
    public function __invoke(AuthenticationService $auth, SsoUserProvisioner $provisioner)
    {
        $user = Socialite::driver('oidc')->user();
        $user = $provisioner->createOrUpdate(SsoUser::fromSocialite($user, 'OpenID Connect'));

        return view('sso-callback', ['loginResponse' => $auth->logUserInOrStartTwoFactorChallenge($user)]);
    }
}

<?php

namespace App\Http\Controllers\SSO;

use App\Attributes\RequiresPlus;
use App\Http\Controllers\Controller;
use App\Services\Auth\AuthenticationService;
use App\Values\User\SsoUser;
use Laravel\Socialite\Facades\Socialite;

#[RequiresPlus]
class OpenIDConnectCallbackController extends Controller
{
}

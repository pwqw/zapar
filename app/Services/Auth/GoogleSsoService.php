<?php

namespace App\Services\Auth;

use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Services\ConsentService;
use App\Models\User;
use App\Values\User\SsoUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleSsoService
{
    public const string ERROR_PROVIDER = 'provider_error';
    public const string ERROR_EMAIL_MISSING = 'email_missing';
    public const string ERROR_EMAIL_UNVERIFIED = 'email_unverified';
    public const string ERROR_CONSENT_UNAVAILABLE = 'consent_unavailable';
    public const string ERROR_CONSENT_EXPIRED = 'consent_expired';

    public function __construct(
        private readonly SsoUserProvisioner $provisioner,
        private readonly ConsentService $consentService,
        private readonly AuthenticationService $authenticationService,
        private readonly SsoSessionStore $sessionStore,
    ) {}

    public function handleCallback(Request $request): RedirectResponse
    {
        $providerError = $request->query('error');

        if (is_string($providerError) && $providerError !== '') {
            return $this->handleProviderError($providerError);
        }

        try {
            $socialiteUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->failed(self::ERROR_PROVIDER);
        }

        $ssoUser = SsoUser::fromSocialite($socialiteUser, 'Google');

        if ($ssoUser->email === null) {
            return $this->failed(self::ERROR_EMAIL_MISSING);
        }

        if (!$ssoUser->emailVerified) {
            return $this->failed(self::ERROR_EMAIL_UNVERIFIED);
        }

        if ($this->provisioner->findKnown($ssoUser)) {
            return $this->logUserIn($this->provisioner->createOrUpdate($ssoUser));
        }

        return $this->requireConsent($ssoUser);
    }

    public function completeConsent(SsoUser $ssoUser): RedirectResponse
    {
        try {
            $user = DB::transaction(function () use ($ssoUser): User {
                $user = $this->provisioner->createOrUpdate($ssoUser);
                $this->consentService->recordAcceptance($user, ConsentSource::GOOGLE);

                return $user;
            });
        } catch (ValidationException) {
            return $this->failed(self::ERROR_CONSENT_UNAVAILABLE);
        }

        $this->sessionStore->forgetPendingIdentity();

        return $this->logUserIn($user);
    }

    public function cancelConsent(): RedirectResponse
    {
        $this->sessionStore->forgetPendingIdentity();

        return redirect('/?sso_notice=consent_cancelled');
    }

    private function logUserIn(User $user): RedirectResponse
    {
        $destination = $this->sessionStore->destination();

        if ($user->hasTwoFactorEnabled()) {
            $this->sessionStore->rememberLoginResponse([
                'two_factor' => true,
                'login_token' => $this->authenticationService->generateTwoFactorLoginToken($user),
            ]);

            return redirect($destination);
        }

        $this->sessionStore->rememberLoginResponse($this->authenticationService->logUserIn($user)->toArray());
        $this->sessionStore->forgetDestination();

        return redirect($destination);
    }

    private function requireConsent(SsoUser $ssoUser): RedirectResponse
    {
        try {
            $this->consentService->assertConfigured();
        } catch (ValidationException) {
            return $this->failed(self::ERROR_CONSENT_UNAVAILABLE);
        }

        $this->sessionStore->storePendingIdentity($ssoUser);

        return redirect('/auth/google/consent');
    }

    private function handleProviderError(string $code): RedirectResponse
    {
        $this->sessionStore->forgetPendingIdentity();

        if ($code === 'access_denied') {
            return redirect('/?sso_notice=cancelled');
        }

        return redirect('/?' . http_build_query(['sso_error' => self::ERROR_PROVIDER]));
    }

    private function failed(string $code): RedirectResponse
    {
        $this->sessionStore->forgetPendingIdentity();

        return redirect('/?' . http_build_query(['sso_error' => $code]));
    }
}

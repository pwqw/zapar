<?php

namespace App\Features\Auth\Services;

use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Exceptions\ConsentUnavailableException;
use App\Features\Auth\Exceptions\GoogleIdTokenException;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use App\Services\Auth\SsoUserProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

class GoogleMobileSsoService
{
    public function __construct(
        private readonly GoogleIdTokenVerifier $verifier,
        private readonly SsoUserProvisioner $provisioner,
        private readonly ConsentService $consentService,
        private readonly AuthenticationService $authenticationService,
    ) {}

    /**
     * @return array{token: string, audio-token: string}
     *     |array{two_factor: true, login_token: string}
     *     |array{requires_consent: true, sso_user: array<string, mixed>, legal_urls: array<string, ?string>}
     */
    public function login(#[SensitiveParameter] string $idToken): array
    {
        throw_unless(sso_google_mobile_configured(), GoogleIdTokenException::invalidToken());

        $ssoUser = $this->verifier->verify($idToken);
        $knownUser = $this->provisioner->findKnown($ssoUser);

        if ($knownUser) {
            return $this->loginResponse($this->provisioner->createOrUpdate($ssoUser));
        }

        try {
            $this->consentService->assertConfigured();
        } catch (ValidationException) {
            throw ConsentUnavailableException::make();
        }

        return [
            'requires_consent' => true,
            'sso_user' => $ssoUser->toArray(),
            'legal_urls' => $this->legalUrls(),
        ];
    }

    /**
     * @return array{token: string, audio-token: string}|array{two_factor: true, login_token: string}
     */
    public function consent(#[SensitiveParameter] string $idToken, bool $terms, bool $privacy): array
    {
        throw_unless(sso_google_mobile_configured(), GoogleIdTokenException::invalidToken());

        throw_unless($terms && $privacy, ValidationException::withMessages([
            'consent' => __('app.consent_accept_all_required'),
        ]));

        $ssoUser = $this->verifier->verify($idToken);

        try {
            $user = DB::transaction(function () use ($ssoUser): User {
                $user = $this->provisioner->createOrUpdate($ssoUser);
                $this->consentService->recordAcceptance($user, ConsentSource::GOOGLE);

                return $user;
            });
        } catch (ValidationException) {
            throw ConsentUnavailableException::make();
        }

        return $this->loginResponse($user);
    }

    /**
     * @return array{token: string, audio-token: string}|array{two_factor: true, login_token: string}
     */
    private function loginResponse(User $user): array
    {
        return $this->authenticationService->logUserInOrStartTwoFactorChallenge($user);
    }

    /** @return array{terms_url: ?string, privacy_url: ?string} */
    private function legalUrls(): array
    {
        /** @var array{links: array{terms: array{url: ?string}, privacy: array{url: ?string}}} $configuration */
        $configuration = $this->consentService->configuration()->toArray();

        return [
            'terms_url' => $configuration['links']['terms']['url'],
            'privacy_url' => $configuration['links']['privacy']['url'],
        ];
    }
}

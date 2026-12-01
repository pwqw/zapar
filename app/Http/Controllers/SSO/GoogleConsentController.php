<?php

namespace App\Http\Controllers\SSO;

use App\Attributes\RequiresPlus;
use App\Features\Auth\Http\Requests\AcceptSsoConsentRequest;
use App\Features\Auth\Services\ConsentService;
use App\Http\Controllers\Controller;
use App\Services\Auth\GoogleSsoService;
use App\Services\Auth\SsoSessionStore;
use Illuminate\Validation\ValidationException;

#[RequiresPlus]
class GoogleConsentController extends Controller
{
    public function __construct(
        private readonly GoogleSsoService $ssoService,
        private readonly SsoSessionStore $sessionStore,
        private readonly ConsentService $consentService,
    ) {}

    public function show()
    {
        abort_unless(sso_google_configured(), 404);

        $ssoUser = $this->sessionStore->pendingIdentity();

        if (!$ssoUser) {
            return redirect('/?sso_error=' . GoogleSsoService::ERROR_CONSENT_EXPIRED);
        }

        try {
            $this->consentService->assertConfigured();
        } catch (ValidationException) {
            $this->sessionStore->forgetPendingIdentity();

            return redirect('/?sso_error=' . GoogleSsoService::ERROR_CONSENT_UNAVAILABLE);
        }

        return view('sso-consent', [
            'configuration' => $this->consentService->configuration()->toArray(),
            'ssoUser' => $ssoUser,
        ]);
    }

    public function store(AcceptSsoConsentRequest $request)
    {
        abort_unless(sso_google_configured(), 404);

        $ssoUser = $this->sessionStore->pendingIdentity();

        if (!$ssoUser) {
            return redirect('/?sso_error=' . GoogleSsoService::ERROR_CONSENT_EXPIRED);
        }

        return $this->ssoService->completeConsent($ssoUser);
    }

    public function cancel()
    {
        return $this->ssoService->cancelConsent();
    }
}

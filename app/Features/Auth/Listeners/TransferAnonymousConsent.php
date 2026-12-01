<?php

namespace App\Features\Auth\Listeners;

use App\Features\Auth\Services\AnonymousSessionService;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\Auth\TokenManager;
use Illuminate\Http\Request;
use SensitiveParameter;

/**
 * A real session (credentials, invitation, one-time token, 2FA, passkey, or Google) creates an
 * access token for an account. When the same request still carries an anonymous token, the consent
 * captured for that anonymous session moves to the account before the anonymous row is removed.
 */
class TransferAnonymousConsent
{
    public function __construct(
        private readonly AnonymousSessionService $anonymousSessions,
        private readonly TokenManager $tokenManager,
        private readonly Request $request,
    ) {}

    public function handle(#[SensitiveParameter] PersonalAccessToken $token): void
    {
        $user = $token->tokenable;
        $bearerToken = $this->request->bearerToken();

        if (!$user instanceof User || $user->isAnonymous() || $bearerToken === null) {
            return;
        }

        $anonymousUser = $this->tokenManager->getUserFromPlainTextToken($bearerToken);

        if (!$anonymousUser?->isAnonymous() || $anonymousUser->is($user)) {
            return;
        }

        if ($this->anonymousSessions->isExpired($anonymousUser)) {
            $this->anonymousSessions->terminate($anonymousUser);

            return;
        }

        $this->anonymousSessions->transferConsentTo($user, $anonymousUser);
    }
}

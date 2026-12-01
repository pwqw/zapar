<?php

namespace App\Services\Auth;

use App\Values\User\SsoUser;
use Illuminate\Http\Request;

class SsoSessionStore
{
    public const string PENDING_IDENTITY = 'sso.google.pending';
    public const string REDIRECT = 'sso.redirect';
    public const string LOGIN_RESPONSE = 'sso.login_response';

    private const int PENDING_IDENTITY_TTL_SECONDS = 600;

    public function rememberDestination(Request $request): void
    {
        $destination = SsoDestination::fromQuery($request->query('redirect_uri'));

        if ($destination !== null) {
            session([self::REDIRECT => $destination]);
        }
    }

    public function destination(): string
    {
        $destination = session(self::REDIRECT);

        return is_string($destination) && $destination !== '' ? $destination : '/';
    }

    public function forgetDestination(): void
    {
        session()->forget(self::REDIRECT);
    }

    public function storePendingIdentity(SsoUser $user): void
    {
        session([
            self::PENDING_IDENTITY => [
                'user' => $user->toSessionPayload(),
                'expires_at' => now()->addSeconds(self::PENDING_IDENTITY_TTL_SECONDS)->getTimestamp(),
            ],
        ]);
    }

    public function pendingIdentity(): ?SsoUser
    {
        $payload = session(self::PENDING_IDENTITY);

        if (!is_array($payload) || !is_array($payload['user'] ?? null) || !is_int($payload['expires_at'] ?? null)) {
            return null;
        }

        if ($payload['expires_at'] < now()->getTimestamp()) {
            $this->forgetPendingIdentity();

            return null;
        }

        return SsoUser::fromSessionPayload($payload['user']);
    }

    public function forgetPendingIdentity(): void
    {
        session()->forget(self::PENDING_IDENTITY);
    }

    /** @param array<string, mixed> $response */
    public function rememberLoginResponse(array $response): void
    {
        session([self::LOGIN_RESPONSE => $response]);
    }
}

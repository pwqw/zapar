<?php

namespace App\Features\Auth\Http;

use Illuminate\Http\Request;

/**
 * Requests that start a real session or a fresh anonymous one while the client still holds an
 * anonymous token. They must not be blocked by the anonymous session's expiry or consent gates.
 */
final class AnonymousSessionRoutes
{
    private const array ESTABLISHMENT_PATHS = [
        'api/me',
        'api/me/otp',
        'api/me/two-factor-challenge',
        'api/me/passkey-login',
        'api/me/anonymous',
        'api/me/google',
        'api/me/google/consent',
        'api/invitations/accept',
        'api/forgot-password',
        'api/reset-password',
    ];

    public static function isEstablishment(Request $request): bool
    {
        return $request->isMethod('POST') && $request->is(...self::ESTABLISHMENT_PATHS);
    }
}

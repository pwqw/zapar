<?php

namespace App\Features\Auth\Services;

use App\Features\Auth\Exceptions\GoogleIdTokenException;
use App\Features\Auth\Values\GoogleTokenClaims;
use App\Values\User\SsoUser;
use Firebase\JWT\JWT;
use Illuminate\Container\Attributes\Config;
use SensitiveParameter;
use stdClass;
use Throwable;

class GoogleIdTokenVerifier
{
    private const int LEEWAY_SECONDS = 60;

    public function __construct(
        private readonly GoogleJwksProvider $keys,
        #[Config('services.google.mobile_client_id')]
        private readonly ?string $clientId = null,
    ) {}

    public function verify(#[SensitiveParameter] string $idToken): SsoUser
    {
        $clientId = $this->clientId;

        throw_if($clientId === null || trim($clientId) === '', GoogleIdTokenException::invalidToken());

        $claims = GoogleTokenClaims::fromToken($this->decode($idToken), $clientId);

        return SsoUser::fromGoogleClaims($claims->toArray());
    }

    private function decode(#[SensitiveParameter] string $idToken): stdClass
    {
        $previousLeeway = JWT::$leeway;
        JWT::$leeway = self::LEEWAY_SECONDS;

        try {
            return JWT::decode($idToken, $this->keys->keys());
        } catch (Throwable) {
            throw GoogleIdTokenException::invalidToken();
        } finally {
            JWT::$leeway = $previousLeeway;
        }
    }
}

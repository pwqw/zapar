<?php

namespace App\Features\Auth\Services;

use App\Features\Auth\Exceptions\GoogleIdTokenException;
use Firebase\JWT\JWK;
use Firebase\JWT\Key;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GoogleJwksProvider
{
    private const string CACHE_KEY = 'google-mobile-jwks';
    private const int CACHE_SECONDS = 3600;
    private const string DEFAULT_URI = 'https://www.googleapis.com/oauth2/v3/certs';

    public function __construct(
        #[Config('services.google.mobile_jwks_uri')]
        private readonly string $jwksUri = self::DEFAULT_URI,
    ) {}

    /** @return array<string, Key> */
    public function keys(): array
    {
        /** @var array<string, mixed> $jwks */
        $jwks = Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, $this->fetchJwks(...));

        try {
            return JWK::parseKeySet($jwks, 'RS256');
        } catch (Throwable) {
            Cache::forget(self::CACHE_KEY);

            throw GoogleIdTokenException::invalidToken();
        }
    }

    /** @return array<string, mixed> */
    private function fetchJwks(): array
    {
        try {
            $response = Http::timeout(5)->get($this->jwksUri);
        } catch (Throwable) {
            throw GoogleIdTokenException::invalidToken();
        }

        throw_unless($response->successful(), GoogleIdTokenException::invalidToken());

        $payload = $response->json();

        throw_unless(
            is_array($payload) && isset($payload['keys']) && is_array($payload['keys']),
            GoogleIdTokenException::invalidToken(),
        );

        return $payload;
    }
}

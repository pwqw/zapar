<?php

namespace App\Values\User;

use Illuminate\Http\Request;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Webmozart\Assert\Assert;

final readonly class SsoUser
{
    private function __construct(
        public string $provider,
        public string $id,
        public ?string $email,
        public string $name,
        public ?string $avatar,
        public bool $emailVerified = true,
    ) {
        self::assertValidProvider($provider);
    }

    public static function fromSocialite(SocialiteUser $socialiteUser, string $provider): self
    {
        $email = $socialiteUser->getEmail();

        return new self(
            provider: $provider,
            id: $socialiteUser->getId(),
            email: $email,
            name: self::nameFromSocialite($socialiteUser, $email),
            avatar: $socialiteUser->getAvatar(),
            emailVerified: self::emailIsVerified($socialiteUser, $provider),
        );
    }

    public static function fromProxyAuthRequest(Request $request): self
    {
        $identifier = $request->header(config('koel.proxy_auth.user_header'));
        $email = filter_var($identifier, FILTER_VALIDATE_EMAIL) ?: "$identifier@reverse.proxy";

        return new self(
            provider: 'Reverse Proxy',
            id: $identifier,
            email: $email,
            name: $request->header(config('koel.proxy_auth.preferred_name_header')) ?: $identifier,
            avatar: null,
        );
    }

    public static function assertValidProvider(string $provider): void
    {
        Assert::oneOf($provider, ['Google', 'OpenID Connect', 'Reverse Proxy']);
    }}

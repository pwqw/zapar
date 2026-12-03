<?php

namespace App\Values\User;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Laravel\Socialite\AbstractUser;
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

    /** @param array{sub: string, email: string, name: string, picture: ?string} $claims */
    public static function fromGoogleClaims(array $claims): self
    {
        return new self(
            provider: 'Google',
            id: $claims['sub'],
            email: $claims['email'],
            name: $claims['name'],
            avatar: $claims['picture'],
            emailVerified: true,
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

    /** @param array<string, mixed> $payload */
    public static function fromSessionPayload(array $payload): self
    {
        $email = Arr::get($payload, 'email');
        $avatar = Arr::get($payload, 'avatar');

        return new self(
            provider: (string) Arr::get($payload, 'provider'),
            id: (string) Arr::get($payload, 'id'),
            email: is_string($email) && $email !== '' ? $email : null,
            name: (string) Arr::get($payload, 'name'),
            avatar: is_string($avatar) && $avatar !== '' ? $avatar : null,
            emailVerified: (bool) Arr::get($payload, 'email_verified', true),
        );
    }

    /**
     * @return array{
     *     provider: string,
     *     id: string,
     *     email: ?string,
     *     name: string,
     *     avatar: ?string,
     *     email_verified: bool
     * }
     */
    public function toSessionPayload(): array
    {
        return [...$this->toArray(), 'email_verified' => $this->emailVerified];
    }

    /** @return array{provider: string, id: string, email: ?string, name: string, avatar: ?string} */
    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'avatar' => $this->avatar,
        ];
    }

    public function emailOrFail(): string
    {
        throw_unless($this->email !== null, InvalidArgumentException::class, 'The SSO user has no email address.');

        return $this->email;
    }

    public static function assertValidProvider(string $provider): void
    {
        Assert::oneOf($provider, ['Google', 'OpenID Connect', 'Reverse Proxy']);
    }

    private static function nameFromSocialite(SocialiteUser $socialiteUser, ?string $email): string
    {
        $name = $socialiteUser->getName() ?? $socialiteUser->getNickname() ?? $email;

        return $name ?? $socialiteUser->getId();
    }

    private static function emailIsVerified(SocialiteUser $socialiteUser, string $provider): bool
    {
        if ($provider !== 'Google' || !$socialiteUser instanceof AbstractUser) {
            return true;
        }

        $raw = (array) $socialiteUser->getRaw();

        $flag = Arr::get($raw, 'email_verified', Arr::get($raw, 'verified_email', true));

        return $flag !== false && $flag !== 'false' && $flag !== 0;
    }
}

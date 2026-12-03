<?php

namespace App\Features\Auth\Values;

use App\Features\Auth\Exceptions\GoogleIdTokenException;
use stdClass;

final readonly class GoogleTokenClaims
{
    private const array ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    private function __construct(
        public string $subject,
        public string $email,
        public string $name,
        public ?string $avatar,
    ) {}

    public static function fromToken(stdClass $claims, string $clientId): self
    {
        $issuer = $claims->iss ?? null;
        $audience = $claims->aud ?? null;
        $subject = $claims->sub ?? null;
        $email = $claims->email ?? null;
        $emailVerified = $claims->email_verified ?? false;

        throw_unless(in_array($issuer, self::ISSUERS, true), GoogleIdTokenException::invalidToken());
        throw_unless($audience === $clientId, GoogleIdTokenException::invalidToken());
        throw_unless(is_string($subject) && $subject !== '', GoogleIdTokenException::invalidToken());
        throw_unless(is_string($email) && $email !== '', GoogleIdTokenException::invalidToken());
        throw_unless($emailVerified === true || $emailVerified === 'true', GoogleIdTokenException::emailUnverified());

        $name = $claims->name ?? null;
        $picture = $claims->picture ?? null;

        return new self(
            subject: $subject,
            email: $email,
            name: is_string($name) && $name !== '' ? $name : $email,
            avatar: is_string($picture) && $picture !== '' ? $picture : null,
        );
    }

    /** @return array{sub: string, email: string, name: string, picture: ?string} */
    public function toArray(): array
    {
        return [
            'sub' => $this->subject,
            'email' => $this->email,
            'name' => $this->name,
            'picture' => $this->avatar,
        ];
    }
}

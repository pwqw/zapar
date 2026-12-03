<?php

namespace App\Features\Auth\Exceptions;

use RuntimeException;

final class GoogleIdTokenException extends RuntimeException
{
    public const string INVALID_TOKEN = 'invalid_token';
    public const string EMAIL_UNVERIFIED = 'email_unverified';

    private function __construct(
        string $message,
        public readonly string $errorCode,
    ) {
        parent::__construct($message);
    }

    public static function invalidToken(): self
    {
        return new self(__('auth::mobile.invalid_token'), self::INVALID_TOKEN);
    }

    public static function emailUnverified(): self
    {
        return new self(__('auth::mobile.email_unverified'), self::EMAIL_UNVERIFIED);
    }
}

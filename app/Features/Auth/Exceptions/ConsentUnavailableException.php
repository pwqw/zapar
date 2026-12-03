<?php

namespace App\Features\Auth\Exceptions;

use RuntimeException;

final class ConsentUnavailableException extends RuntimeException
{
    public const string CODE = 'consent_unavailable';
    public const int STATUS = 422;

    public static function make(): self
    {
        return new self(__('auth::mobile.consent_unavailable'));
    }
}

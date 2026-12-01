<?php

namespace App\Features\Auth\Enums;

enum ConsentSource: string
{
    case REGISTRATION = 'REGISTRATION';
    case GOOGLE = 'GOOGLE';
    case ANONYMOUS = 'ANONYMOUS';
    case INVITATION = 'INVITATION';
    case UPDATE = 'UPDATE';

    public function toApiValue(): string
    {
        return strtolower($this->value);
    }
}

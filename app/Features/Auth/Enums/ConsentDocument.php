<?php

namespace App\Features\Auth\Enums;

enum ConsentDocument: string
{
    case TERMS = 'TERMS';
    case PRIVACY = 'PRIVACY';

    public function toApiValue(): string
    {
        return strtolower($this->value);
    }
}

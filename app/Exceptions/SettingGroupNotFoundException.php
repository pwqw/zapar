<?php

namespace App\Exceptions;

use InvalidArgumentException;

class SettingGroupNotFoundException extends InvalidArgumentException
{
    public function __construct(string $key)
    {
        parent::__construct(sprintf('Setting group "%s" is not registered.', $key));
    }
}

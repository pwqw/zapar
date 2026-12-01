<?php

namespace App\Rules;

use App\Values\User\UserPreferences;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CustomizableUserPreference implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!UserPreferences::customizable($value)) {
            $fail(__('app.invalid_or_uncustomizable_preference'));
        }
    }
}

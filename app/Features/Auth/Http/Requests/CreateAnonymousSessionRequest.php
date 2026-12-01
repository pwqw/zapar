<?php

namespace App\Features\Auth\Http\Requests;

use App\Features\Auth\Services\AnonymousSessionService;
use Illuminate\Validation\Rule;

class CreateAnonymousSessionRequest extends AcceptConsentRequest
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'locale' => ['sometimes', Rule::string(), Rule::in(AnonymousSessionService::SUPPORTED_LOCALES)],
        ];
    }
}

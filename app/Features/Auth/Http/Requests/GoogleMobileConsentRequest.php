<?php

namespace App\Features\Auth\Http\Requests;

use Illuminate\Validation\Rule;

class GoogleMobileConsentRequest extends GoogleMobileLoginRequest
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'terms' => [Rule::accepted()],
            'privacy' => [Rule::accepted()],
        ];
    }

    /** @inheritdoc */
    public function messages(): array
    {
        $message = __('app.consent_accept_all_required');

        return [
            'terms.accepted' => $message,
            'privacy.accepted' => $message,
        ];
    }
}

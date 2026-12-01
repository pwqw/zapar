<?php

namespace App\Features\Auth\Http\Requests;

use App\Http\Requests\API\Request;
use Illuminate\Validation\Rule;

class AcceptConsentRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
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

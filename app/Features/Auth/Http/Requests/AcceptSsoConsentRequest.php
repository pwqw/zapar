<?php

namespace App\Features\Auth\Http\Requests;

use App\Http\Requests\API\Request;
use Illuminate\Validation\Rule;

class AcceptSsoConsentRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'accepted' => [Rule::accepted()],
        ];
    }

    /** @inheritdoc */
    public function messages(): array
    {
        return [
            'accepted.accepted' => __('app.consent_accept_all_required'),
        ];
    }
}

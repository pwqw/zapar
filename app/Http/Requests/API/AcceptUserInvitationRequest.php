<?php

namespace App\Http\Requests\API;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * @property-read string $token
 * @property-read string $name
 * @property-read string $password
 * @property-read bool $accept_terms
 * @property-read bool $accept_privacy
 */
class AcceptUserInvitationRequest extends Request
{
    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'name' => [Rule::required()],
            'token' => [Rule::required()],
            'password' => [Rule::required(), Password::defaults()],
            'accept_terms' => [Rule::accepted()],
            'accept_privacy' => [Rule::accepted()],
        ];
    }

    /** @inheritdoc */
    public function messages(): array
    {
        $message = __('app.consent_accept_all_required');

        return [
            'accept_terms.accepted' => $message,
            'accept_privacy.accepted' => $message,
        ];
    }
}

<?php

namespace App\Http\Requests\API;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * @property-read string $email
 */
class RevokeUserInvitationRequest extends Request
{
    public function authorize(): bool
    {
        /** @var User $currentUser */
        $currentUser = $this->user();

        return $currentUser->can('manage', User::class);
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'email' => [
                Rule::required(),
                Rule::email(),
                Rule::unique('users', 'email')->whereNot('organization_id', $this->user()->organization_id),
            ],
        ];
    }
}

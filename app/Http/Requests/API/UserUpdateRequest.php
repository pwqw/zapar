<?php

namespace App\Http\Requests\API;

use App\Enums\Acl\Role;
use App\Http\Requests\API\Concerns\ValidatesRole;
use App\Models\User;
use App\Values\User\UserUpdateData;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * @property-read string $password
 * @property-read string $name
 * @property-read string $email
 * @property-read ?bool $verified
 */
class UserUpdateRequest extends Request
{
    use ValidatesRole;

    public function authorize(): bool
    {
        /** @var User $currentUser */
        $currentUser = $this->user();

        /** @var User $userToUpdate */
        $userToUpdate = $this->route('user');

        if ($currentUser->cannot('update', $userToUpdate)) {
            return false;
        }

        if ($this->has('verified') && $currentUser->cannot('verify', User::class)) {
            return false;
        }

        if ($currentUser->role === Role::ADMIN) {
            return true;
        }

        if ($this->filled('password')) {
            return false;
        }

        return !$this->has('email') || $this->input('email') === $userToUpdate->email;
    }

    /** @inheritdoc */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');

        return [
            'name' => [Rule::required()],
            'email' => [Rule::required(), Rule::email(), Rule::unique('users', 'email')->ignore($target->id)],
            'password' => [Rule::sometimes(), Password::defaults()],
            'role' => $this->roleRule(),
            'verified' => [Rule::boolean()],
        ];
    }

    public function toDto(): UserUpdateData
    {
        return UserUpdateData::make(
            name: $this->name,
            email: $this->email,
            plainTextPassword: $this->password,
            role: $this->enum('role', Role::class),
            verified: $this->has('verified') ? $this->boolean('verified') : null,
        );
    }
}

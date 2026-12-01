<?php

namespace App\Values\User;

use App\Enums\Acl\Role;
use SensitiveParameter;

final readonly class UserUpdateData
{
    public ?string $password;

    private function __construct(
        public string $name,
        public string $email,
        #[SensitiveParameter]
        ?string $plainTextPassword,
        public ?Role $role,
        public ?bool $verified,
        public ?AvatarUpdateData $avatar,
    ) {
        $this->password = $plainTextPassword === '' ? null : $plainTextPassword;
    }

    public static function make(
        string $name,
        string $email,
        #[SensitiveParameter]
        ?string $plainTextPassword = null,
        ?Role $role = null,
        ?bool $verified = null,
        ?AvatarUpdateData $avatar = null,
    ): self {
        return new self(
            name: $name,
            email: $email,
            plainTextPassword: $plainTextPassword,
            role: $role,
            verified: $verified,
            avatar: $avatar,
        );
    }
}

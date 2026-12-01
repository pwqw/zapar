<?php

namespace App\Services;

use App\Exceptions\UserProspectUpdateDeniedException;
use App\Models\User;
use App\Values\User\UserUpdateData;

class UserProspectGuard
{
    public function assertProspectSensitiveFieldsAreUnchanged(User $user, UserUpdateData $dto): void
    {
        throw_if($user->is_prospect && $this->changesCredentials($user, $dto), new UserProspectUpdateDeniedException());
    }

    private function changesCredentials(User $user, UserUpdateData $dto): bool
    {
        return $dto->email !== $user->email || $dto->password !== null || $dto->verified !== null;
    }
}

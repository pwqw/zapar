<?php

namespace App\Services\Auth;

use App\Enums\Acl\Role;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\UserService;
use App\Values\User\SsoUser;
use App\Values\User\UserCreateData;
use Illuminate\Container\Attributes\Config;

class SsoUserProvisioner
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly UserService $userService,
        #[Config('koel.sso.default_role')]
        private readonly Role $defaultSsoRole = Role::USER,
    ) {}

    public function createOrUpdate(SsoUser $ssoUser): User
    {
        $knownUser = $this->findKnown($ssoUser);

        if (!$knownUser) {
            return $this->userService->createUser(UserCreateData::fromSsoUser($ssoUser, $this->defaultSsoRole));
        }

        return $this->link($knownUser, $ssoUser);
    }

    public function findKnown(SsoUser $ssoUser): ?User
    {
        $linkedUser = $this->repository->findOneBySso($ssoUser);

        if ($linkedUser) {
            return $linkedUser;
        }

        if ($ssoUser->email === null) {
            return null;
        }

        if ($ssoUser->provider === 'Google' && !$ssoUser->emailVerified) {
            return null;
        }

        return $this->repository->findOneByEmail($ssoUser->email);
    }

    private function link(User $user, SsoUser $ssoUser): User
    {
        $changes = [
            'sso_id' => $ssoUser->id,
            'sso_provider' => $ssoUser->provider,
        ];

        if ($user->is_prospect) {
            $changes['name'] = $ssoUser->name;
            $changes['invitation_token'] = null;
            $changes['invitation_accepted_at'] = now();
        }

        $user->update([...$changes, ...$this->avatarChanges($user, $ssoUser)]);

        return $user;
    }

    /** @return array{avatar?: string, avatar_source?: string} */
    private function avatarChanges(User $user, SsoUser $ssoUser): array
    {
        if ($ssoUser->provider === 'Google') {
            if ($ssoUser->avatar === null) {
                return [];
            }

            $currentAvatar = $user->getRawOriginal('avatar');

            if ($currentAvatar !== null && $user->avatar_source !== User::AVATAR_SOURCE_GOOGLE) {
                return [];
            }

            return ['avatar' => $ssoUser->avatar, 'avatar_source' => User::AVATAR_SOURCE_GOOGLE];
        }

        if ($user->has_custom_avatar || $ssoUser->avatar === null) {
            return [];
        }

        return ['avatar' => $ssoUser->avatar, 'avatar_source' => User::AVATAR_SOURCE_MANUAL];
    }
}

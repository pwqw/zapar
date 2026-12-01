<?php

/** @noinspection PhpIncompatibleReturnTypeInspection */

namespace App\Repositories;

use App\Builders\UserBuilder;
use App\Enums\Acl\Role as RoleEnum;
use App\Models\Organization;
use App\Models\User;
use App\Values\User\SsoUser;
use Illuminate\Database\Eloquent\Collection;
use SensitiveParameter;

/**
 * @extends Repository<User>
 */
class UserRepository extends Repository
{
    public function getOrCreateFirstAdmin(): User
    {
        $defaultOrganization = Organization::default();

        return User::query()
            ->whereRole(RoleEnum::ADMIN)
            ->where('organization_id', $defaultOrganization->id)
            ->oldest()
            ->firstOr(static function () use ($defaultOrganization): User {
                /** @var User $user */
                $user = User::query()->create([
                    'email' => User::FIRST_ADMIN_EMAIL,
                    'name' => User::FIRST_ADMIN_NAME,
                    'password' => User::FIRST_ADMIN_PASSWORD,
                    'organization_id' => $defaultOrganization->id,
                ]);

                return $user->syncRoles(RoleEnum::ADMIN);
            });
    }

    public function findOldestAdminOtherThan(User $user): ?User
    {
        return User::query()
            ->whereRole(RoleEnum::ADMIN)
            ->where('organization_id', $user->organization_id)
            ->whereKeyNot($user->id)
            ->oldest()
            ->first();
    }

    public function findOneByEmail(string $email): ?User
    {
        return User::query()->firstWhere('email', $email);
    }

    public function findOneByEmailInOrganization(string $email, Organization $organization): ?User
    {
        return User::query()->where('organization_id', $organization->id)->firstWhere('email', $email);
    }

    /** @return Collection<int, User> */
    public function getManageableInOrganization(User $viewer): Collection
    {
        return User::query()
            ->where('organization_id', $viewer->organization_id)
            ->whereNotAnonymous()
            ->when($viewer->role !== RoleEnum::ADMIN, static fn (UserBuilder $query): UserBuilder => $query->where(
                'invited_by_id',
                $viewer->id,
            ))
            ->get();
    }

    public function countPendingInvitationsBy(User $invitor): int
    {
        return User::query()->where('invited_by_id', $invitor->id)->whereNotNull('invitation_token')->count();
    }

    public function findOneBySubsonicApiKeyHash(#[SensitiveParameter] string $hash): ?User
    {
        return User::query()->firstWhere('subsonic_api_key_hash', $hash);
    }

    public function findOneBySso(SsoUser $ssoUser): ?User
    {
        return User::query()->firstWhere([
            'sso_id' => $ssoUser->id,
            'sso_provider' => $ssoUser->provider,
        ]);
    }

    public function getOneLockedForUpdate(int $id): User
    {
        return User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function getOneByPublicId(string $publicId): User
    {
        return $this->getOneBy(['public_id' => $publicId]);
    }
}

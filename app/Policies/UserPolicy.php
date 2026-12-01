<?php

namespace App\Policies;

use App\Enums\Acl\Permission;
use App\Enums\Acl\Role;
use App\Facades\License;
use App\Models\User;
use App\Repositories\UserRepository;

class UserPolicy
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function manage(User $currentUser): bool
    {
        return $currentUser->hasPermissionTo(Permission::MANAGE_USERS);
    }

    public function update(User $currentUser, User $userToUpdate): bool
    {
        return (
            $currentUser->hasPermissionTo(Permission::MANAGE_USERS)
            && $userToUpdate->isNot($currentUser)
            && $this->isWithinScope($currentUser, $userToUpdate)
            && $currentUser->role->canManage($userToUpdate->role)
            && ($currentUser->role === Role::ADMIN || $userToUpdate->invitation_accepted_at === null)
        );
    }

    public function destroy(User $currentUser, User $userToDestroy): bool
    {
        return (
            $currentUser->hasPermissionTo(Permission::MANAGE_USERS)
            && $userToDestroy->isNot($currentUser)
            && $this->isWithinScope($currentUser, $userToDestroy)
            && $currentUser->role->canManage($userToDestroy->role)
            && $this->isNotTheLastAdmin($currentUser, $userToDestroy)
        );
    }

    public function verify(User $currentUser): bool
    {
        return $currentUser->role === Role::ADMIN;
    }

    public function embed(User $currentUser, User $favoritesOwner): bool
    {
        return !$currentUser->isGuest() && $currentUser->is($favoritesOwner);
    }

    public function upload(User $currentUser): bool
    {
        if (License::isCommunity()) {
            return $currentUser->hasPermissionTo(Permission::MANAGE_SONGS);
        }

        // On Plus, every authenticated user can upload to their own library — except Guests,
        // who have no library by design.
        return $currentUser->role !== Role::GUEST;
    }

    private function isWithinScope(User $currentUser, User $target): bool
    {
        return (
            $target->organization_id === $currentUser->organization_id
            && ($currentUser->role === Role::ADMIN || $target->invited_by_id === $currentUser->id)
        );
    }

    private function isNotTheLastAdmin(User $currentUser, User $target): bool
    {
        if ($currentUser->role !== Role::ADMIN || $target->role !== Role::ADMIN) {
            return true;
        }

        return $this->userRepository->findOldestAdminOtherThan($target) !== null;
    }
}

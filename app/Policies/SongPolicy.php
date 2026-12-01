<?php

namespace App\Policies;

use App\Enums\Acl\Permission;
use App\Facades\License;
use App\Models\Song;
use App\Models\User;

class SongPolicy
{
    public function access(User $user, Song $song): bool
    {
        return License::isCommunity() || $song->accessibleBy($user);
    }

    public function embed(User $user, Song $song): bool
    {
        return !$user->isGuest() && $this->access($user, $song);
    }

    public function own(User $user, Song $song): bool
    {
        return $song->ownedBy($user);
    }

    public function delete(User $user, Song $song): bool
    {
        return $this->edit($user, $song);
    }

    public function changeVisibility(User $user, Song $song): bool
    {
        return $user->verified && ($user->hasPermissionTo(Permission::MANAGE_SONGS) || $this->own($user, $song));
    }

    public function edit(User $user, Song $song): bool
    {
        return $user->hasPermissionTo(Permission::MANAGE_SONGS) || License::isPlus() && $song->ownedBy($user);
    }

    public function download(User $user, Song $song): bool
    {
        return $this->access($user, $song);
    }
}

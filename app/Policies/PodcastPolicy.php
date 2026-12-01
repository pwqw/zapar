<?php

namespace App\Policies;

use App\Enums\Acl\Permission;
use App\Models\Podcast;
use App\Models\User;

class PodcastPolicy
{
    public function access(User $user, Podcast $podcast): bool
    {
        return $user->subscribedToPodcast($podcast);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(Permission::MANAGE_PODCASTS);
    }

    public function view(User $user, Podcast $podcast): bool
    {
        return $user->subscribedToPodcast($podcast);
    }

    public function edit(User $user, Podcast $podcast): bool
    {
        return $user->hasPermissionTo(Permission::MANAGE_PODCASTS) || $podcast->added_by === $user->id;
    }

    public function update(User $user, Podcast $podcast): bool
    {
        // The update policy is the same as edit for podcasts.
        return $this->edit($user, $podcast);
    }

    public function delete(User $user, Podcast $podcast): bool
    {
        // The delete policy is the same as edit for podcasts.
        return $this->update($user, $podcast);
    }
}

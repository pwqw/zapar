<?php

namespace App\Rules;

use App\Facades\License;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

final class AllPlaylistsAreAccessibleBy implements ValidationRule
{
    public function __construct(
        private readonly User $user,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $accessiblePlaylists = $this->user->playlists;

        if (License::isPlus()) {
            $accessiblePlaylists = $accessiblePlaylists->merge($this->user->collaboratedPlaylists);
        }

        if (array_diff(Arr::wrap($value), $accessiblePlaylists->modelKeys())) {
            $fail(License::isPlus() ? __('app.not_all_playlists_accessible') : __('app.not_all_playlists_belong'));
        }
    }
}

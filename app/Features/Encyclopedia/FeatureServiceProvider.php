<?php

namespace App\Features\Encyclopedia;

use App\Enums\Acl\Role;
use App\Facades\License;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Models\Album;
use App\Models\Artist;
use App\Models\User;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    /** @inheritdoc */
    protected function abilities(): array
    {
        return [
            'manageEncyclopedia' => static function (User $user, Artist|Album $entity): bool {
                if (!License::isPlus()) {
                    return true;
                }

                return $user->role === Role::ADMIN || $user->role === Role::MANAGER || $entity->user_id === $user->id;
            },
        ];
    }
}

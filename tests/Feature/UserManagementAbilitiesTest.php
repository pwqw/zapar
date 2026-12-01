<?php

namespace Tests\Feature;

use App\Enums\Acl\Permission;
use App\Enums\Acl\Role;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_manager;
use function Tests\create_user;

class UserManagementAbilitiesTest extends TestCase
{
    private const array MANAGEMENT_PERMISSIONS = [
        Permission::MANAGE_USERS,
        Permission::MANAGE_SONGS,
        Permission::MANAGE_RADIO_STATIONS,
        Permission::MANAGE_PODCASTS,
    ];

    #[Test]
    public function userRoleGetsTheManagementAbilitiesButNotSettings(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);

        foreach (self::MANAGEMENT_PERMISSIONS as $permission) {
            self::assertTrue($user->hasPermissionTo($permission));
        }

        self::assertFalse($user->hasPermissionTo(Permission::MANAGE_SETTINGS));
    }

    #[Test]
    public function managerRoleKeepsTheSameManagementAbilities(): void
    {
        $manager = create_manager();

        foreach (self::MANAGEMENT_PERMISSIONS as $permission) {
            self::assertTrue($manager->hasPermissionTo($permission));
        }

        self::assertFalse($manager->hasPermissionTo(Permission::MANAGE_SETTINGS));
    }
}

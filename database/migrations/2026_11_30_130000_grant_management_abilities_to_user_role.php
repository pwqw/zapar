<?php

use App\Enums\Acl\Permission;
use App\Enums\Acl\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;

return new class extends Migration {
    private const array USER_MANAGEMENT_PERMISSIONS = [
        Permission::MANAGE_USERS,
        Permission::MANAGE_SONGS,
        Permission::MANAGE_RADIO_STATIONS,
        Permission::MANAGE_PODCASTS,
    ];

    public function up(): void
    {
        $permissions = array_map(
            static fn (Permission $permission): PermissionContract => PermissionModel::findOrCreate($permission->value),
            self::USER_MANAGEMENT_PERMISSIONS,
        );

        RoleModel::findOrCreate(Role::USER->value)->givePermissionTo($permissions);
    }

    public function down(): void
    {
        $userRole = RoleModel::query()->where('name', Role::USER->value)->first();

        if (!$userRole) {
            return;
        }

        $permissionNames = array_map(
            static fn (Permission $permission): string => $permission->value,
            self::USER_MANAGEMENT_PERMISSIONS,
        );

        $permissions = PermissionModel::query()
            ->whereIn('name', $permissionNames)
            ->pluck('name')
            ->all();

        $userRole->revokePermissionTo($permissions);
    }
};

<?php

use App\Enums\Acl\Permission;
use App\Enums\Acl\Role;
use Illuminate\Database\Migrations\Migration;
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
        foreach (self::USER_MANAGEMENT_PERMISSIONS as $permission) {
            PermissionModel::findOrCreate($permission->value);
        }

        RoleModel::findOrCreate(Role::USER->value)->givePermissionTo(self::USER_MANAGEMENT_PERMISSIONS);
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

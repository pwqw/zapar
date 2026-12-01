<?php

namespace Tests\Feature\Migration;

use App\Enums\Acl\Permission;
use App\Enums\Acl\Role;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GrantManagementAbilitiesToUserRoleMigrationTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() === 'pgsql') {
            self::markTestSkipped('PostgreSQL cannot resolve insert IDs while pretending.');
        }
    }

    #[Test]
    public function itPreviewsAndGrantsTheManagementPermissionsAgainstALegacyPermissionSet(): void
    {
        $names = [
            Permission::MANAGE_USERS->value,
            Permission::MANAGE_SONGS->value,
            Permission::MANAGE_RADIO_STATIONS->value,
            Permission::MANAGE_PODCASTS->value,
        ];

        $permissionIds = DB::table('permissions')->whereIn('name', $names)->pluck('id')->all();

        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $migration = require database_path('migrations/2026_11_30_130000_grant_management_abilities_to_user_role.php');
        $preview = DB::connection()->pretend($migration->up(...));

        $this->assertTrue(collect($preview)->contains(
            static fn (array $query): bool => (
                str_starts_with(strtolower($query['query']), 'insert into')
                && str_contains($query['query'], 'role_has_permissions')
            ),
        ));

        $migration->up();

        $this->assertTrue(RoleModel::findOrCreate(Role::USER->value)->hasAllPermissions($names));
    }
}

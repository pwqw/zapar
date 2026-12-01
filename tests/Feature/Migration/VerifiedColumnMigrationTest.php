<?php

namespace Tests\Feature\Migration;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class VerifiedColumnMigrationTest extends TestCase
{
    #[Test]
    public function itKeepsTheLegacyColumnAndItsValuesWhenItAlreadyExists(): void
    {
        $user = create_user(['verified' => true]);

        $migration = require database_path('migrations/2026_11_30_120000_add_verified_to_users_table.php');
        $migration->up();

        $this->assertSame(1, (int) DB::table('users')->where('id', $user->id)->value('verified'));
        $this->assertSame(1, DB::table('users')->where('verified', true)->count());
    }
}

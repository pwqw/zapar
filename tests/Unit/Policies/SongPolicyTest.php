<?php

namespace Tests\Unit\Policies;

use App\Enums\Acl\Role;
use App\Models\Song;
use App\Policies\SongPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\PlusTestCase;

use function Tests\create_guest;
use function Tests\create_user;

class SongPolicyTest extends PlusTestCase
{
    #[Test]
    public function userWithManageSongsAbilityCanEditAndDeleteSongsTheyDoNotOwn(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $song = Song::factory()->for(create_user(), 'owner')->private()->createOne();

        $policy = new SongPolicy();

        self::assertTrue($policy->edit($user, $song));
        self::assertTrue($policy->delete($user, $song));
    }

    #[Test]
    public function userWithoutManageSongsAbilityCannotEditOrDeleteSongsTheyDoNotOwn(): void
    {
        $user = create_guest();
        $song = Song::factory()->for(create_user(), 'owner')->private()->createOne();

        $policy = new SongPolicy();

        self::assertFalse($policy->edit($user, $song));
        self::assertFalse($policy->delete($user, $song));
    }

    #[Test]
    public function ownerCanEditAndDeleteTheirSongWithoutTheAbility(): void
    {
        $user = create_user();
        $song = Song::factory()->for($user, 'owner')->private()->createOne();

        $policy = new SongPolicy();

        self::assertTrue($policy->edit($user, $song));
        self::assertTrue($policy->delete($user, $song));
    }
}

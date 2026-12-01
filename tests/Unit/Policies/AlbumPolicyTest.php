<?php

namespace Tests\Unit\Policies;

use App\Enums\Acl\Role;
use App\Models\Album;
use App\Policies\AlbumPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\PlusTestCase;

use function Tests\create_guest;
use function Tests\create_user;

class AlbumPolicyTest extends PlusTestCase
{
    #[Test]
    public function userWithManageSongsAbilityCanUpdateAlbumsTheyDoNotOwn(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $album = Album::factory()->for(create_user())->createOne();

        self::assertTrue(app(AlbumPolicy::class)->update($user, $album));
    }

    #[Test]
    public function userWithoutManageSongsAbilityCannotUpdateAlbumsTheyDoNotOwn(): void
    {
        $user = create_guest();
        $album = Album::factory()->for(create_user())->createOne();

        self::assertFalse(app(AlbumPolicy::class)->update($user, $album));
    }

    #[Test]
    public function ownerCanUpdateTheirAlbumWithoutTheAbility(): void
    {
        $user = create_user();
        $album = Album::factory()->for($user)->createOne();

        self::assertTrue(app(AlbumPolicy::class)->update($user, $album));
    }
}

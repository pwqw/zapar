<?php

namespace Tests\Unit\Policies;

use App\Enums\Acl\Role;
use App\Models\Artist;
use App\Policies\ArtistPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\PlusTestCase;

use function Tests\create_guest;
use function Tests\create_user;

class ArtistPolicyTest extends PlusTestCase
{
    #[Test]
    public function userWithManageSongsAbilityCanUpdateAndMergeArtistsTheyDoNotOwn(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $source = Artist::factory()->for(create_user())->createOne();
        $target = Artist::factory()->for(create_user())->createOne();

        $policy = app(ArtistPolicy::class);

        self::assertTrue($policy->update($user, $source));
        self::assertTrue($policy->merge($user, $source, $target));
    }

    #[Test]
    public function userWithoutManageSongsAbilityCannotUpdateArtistsTheyDoNotOwn(): void
    {
        $user = create_guest();
        $artist = Artist::factory()->for(create_user())->createOne();

        self::assertFalse(app(ArtistPolicy::class)->update($user, $artist));
    }

    #[Test]
    public function ownerCanUpdateTheirArtistWithoutTheAbility(): void
    {
        $user = create_user();
        $artist = Artist::factory()->for($user)->createOne();

        self::assertTrue(app(ArtistPolicy::class)->update($user, $artist));
    }
}

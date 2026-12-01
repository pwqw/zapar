<?php

namespace Tests\Unit\Policies;

use App\Enums\Acl\Role;
use App\Models\Podcast;
use App\Policies\PodcastPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_guest;
use function Tests\create_user;

class PodcastPolicyTest extends TestCase
{
    #[Test]
    public function userWithManagePodcastsAbilityCanCreateAndManagePodcastsTheyDidNotAdd(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $podcast = Podcast::factory()->createOne(['added_by' => create_user()->id]);

        $policy = new PodcastPolicy();

        self::assertTrue($policy->create($user));
        self::assertTrue($policy->edit($user, $podcast));
        self::assertTrue($policy->update($user, $podcast));
        self::assertTrue($policy->delete($user, $podcast));
    }

    #[Test]
    public function userWithoutManagePodcastsAbilityCannotCreateOrManagePodcastsTheyDidNotAdd(): void
    {
        $guest = create_guest();
        $podcast = Podcast::factory()->createOne(['added_by' => create_user()->id]);

        $policy = new PodcastPolicy();

        self::assertFalse($policy->create($guest));
        self::assertFalse($policy->edit($guest, $podcast));
        self::assertFalse($policy->delete($guest, $podcast));
    }

    #[Test]
    public function userWithoutManagePodcastsAbilityCanStillManageThePodcastTheyAdded(): void
    {
        $user = create_user();
        $podcast = Podcast::factory()->createOne(['added_by' => $user->id]);

        $policy = new PodcastPolicy();

        self::assertTrue($policy->edit($user, $podcast));
        self::assertTrue($policy->delete($user, $podcast));
    }
}

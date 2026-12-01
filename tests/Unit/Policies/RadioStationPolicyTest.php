<?php

namespace Tests\Unit\Policies;

use App\Enums\Acl\Role;
use App\Models\Organization;
use App\Models\RadioStation;
use App\Policies\RadioStationPolicy;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_guest;
use function Tests\create_user;

class RadioStationPolicyTest extends TestCase
{
    #[Test]
    public function grantAccessToPublicStationsOfTheSameOrganizationOnly(): void
    {
        $user = create_user();
        $stationOfSameOrganization = RadioStation::factory()->for(create_user())->createOne(['is_public' => true]);
        $stationOfOtherOrganization = RadioStation::factory()->for(create_user([
            'organization_id' => Organization::factory(),
        ]))->createOne(['is_public' => true]);

        $policy = new RadioStationPolicy();

        self::assertTrue($policy->access($user, $stationOfSameOrganization));
        self::assertFalse($policy->access($user, $stationOfOtherOrganization));
    }

    #[Test]
    public function userWithManageRadioStationsAbilityCanEditStationsOfTheSameOrganization(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $station = RadioStation::factory()->for(create_user())->createOne(['is_public' => false]);

        $policy = new RadioStationPolicy();

        self::assertTrue($policy->edit($user, $station));
        self::assertTrue($policy->update($user, $station));
        self::assertTrue($policy->delete($user, $station));
    }

    #[Test]
    public function userWithManageRadioStationsAbilityCannotEditStationsOfAnotherOrganization(): void
    {
        $user = create_user();
        $user->syncRoles(Role::USER);
        $station = RadioStation::factory()->for(create_user([
            'organization_id' => Organization::factory(),
        ]))->createOne(['is_public' => false]);

        self::assertFalse((new RadioStationPolicy())->edit($user, $station));
    }

    #[Test]
    public function userWithoutManageRadioStationsAbilityCannotEditStationsTheyDoNotOwn(): void
    {
        $guest = create_guest();
        $station = RadioStation::factory()->for(create_user())->createOne(['is_public' => false]);

        $policy = new RadioStationPolicy();

        self::assertFalse($policy->edit($guest, $station));
        self::assertFalse($policy->delete($guest, $station));
    }

    #[Test]
    public function ownerCanEditTheirStationWithoutTheAbility(): void
    {
        $user = create_user();
        $station = RadioStation::factory()->for($user)->createOne(['is_public' => false]);

        self::assertTrue((new RadioStationPolicy())->edit($user, $station));
    }
}

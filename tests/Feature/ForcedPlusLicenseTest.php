<?php

namespace Tests\Feature;

use App\Enums\Acl\Role;
use App\Facades\License;
use App\Models\License as LicenseModel;
use App\Models\Song;
use App\Values\License\LicenseStatus;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_guest;
use function Tests\create_user;

class ForcedPlusLicenseTest extends TestCase
{
    private function resolveLicenseFromConfig(): void
    {
        License::clearResolvedInstance('License');
        $this->app->forgetScopedInstances();
    }

    #[Test]
    public function forcedPlusEnablesPlusCapabilitiesWithoutLicensingTheInstallation(): void
    {
        config([
            'koel.force_plus_license' => true,
            'koel.media_browser.enabled' => true,
        ]);

        $this->resolveLicenseFromConfig();

        $response = $this->getAs('/api/data', create_user());

        $response
            ->assertJsonPath('koel_plus.active', true)
            ->assertJsonPath('koel_plus.forced', true)
            ->assertJsonPath('koel_plus.short_key', null)
            ->assertJsonPath('koel_plus.customer_name', null)
            ->assertJsonPath('koel_plus.customer_email', null)
            ->assertJsonPath('uses_media_browser', true);

        $this->assertDatabaseCount('licenses', 0);
    }

    #[Test]
    public function plusStaysOffWithoutTheSwitch(): void
    {
        config(['koel.media_browser.enabled' => true]);

        $this->resolveLicenseFromConfig();

        $response = $this->getAs('/api/data', create_user());

        $response
            ->assertJsonPath('koel_plus.active', false)
            ->assertJsonPath('koel_plus.forced', false)
            ->assertJsonPath('uses_media_browser', false);
    }

    #[Test]
    public function realLicenseKeepsWorkingWithoutTheSwitch(): void
    {
        $license = LicenseModel::factory()->createOne();
        Cache::put('license_status', LicenseStatus::valid($license));

        $this->resolveLicenseFromConfig();

        $response = $this->getAs('/api/data', create_user());

        $response
            ->assertJsonPath('koel_plus.active', true)
            ->assertJsonPath('koel_plus.forced', false)
            ->assertJsonPath('koel_plus.short_key', $license->short_key)
            ->assertJsonPath('koel_plus.customer_name', $license->meta->customerName)
            ->assertJsonPath('koel_plus.customer_email', $license->meta->customerEmail);
    }

    #[Test]
    public function forcedPlusMakesPlusOnlyRolesAssignable(): void
    {
        config(['koel.force_plus_license' => true]);

        $this->resolveLicenseFromConfig();

        $this
            ->getAs('/api/data', create_admin())
            ->assertJsonPath('assignable_roles.0.id', Role::GUEST->value)
            ->assertJsonPath('assignable_roles.1.id', Role::USER->value)
            ->assertJsonPath('assignable_roles.2.id', Role::MANAGER->value)
            ->assertJsonPath('assignable_roles.3.id', Role::ADMIN->value);
    }

    #[Test]
    public function forcedPlusDoesNotLetUnverifiedUsersChangeSongVisibility(): void
    {
        $owner = create_user();
        $song = Song::factory()->for($owner, 'owner')->private()->createOne();

        config(['koel.force_plus_license' => true]);

        $this->resolveLicenseFromConfig();

        $this->putAs('api/songs/publicize', ['songs' => [$song->id]], $owner)->assertForbidden();

        self::assertFalse($song->refresh()->is_public);
    }

    #[Test]
    public function forcingPlusDoesNotChangeStoredUserPermissions(): void
    {
        $guest = create_guest();

        config(['koel.force_plus_license' => true]);

        $this->resolveLicenseFromConfig();

        $this->getAs('/api/data', $guest)->assertOk();

        self::assertSame(Role::GUEST, $guest->refresh()->role);
    }
}

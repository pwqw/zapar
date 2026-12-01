<?php

namespace Tests\Feature\RemovePlus;

use App\Enums\Acl\Permission;
use App\Facades\License;
use App\Features\Support\Enums\UiSurface;
use App\Features\Support\UiFlagRegistry;
use App\Models\Setting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class RemovePlusSettingsTest extends TestCase
{
    private const string ENDPOINT = '/api/settings/remove-plus';

    private const array SURFACES = [
        'plus_upgrade',
        'plus_edition',
        'plus_support',
        'plus_attribution',
        'plus_release_notice',
        'plus_sponsorship_bar',
    ];

    #[Test]
    public function returnsEverySurfaceVisibleByDefault(): void
    {
        $response = $this->getAs(self::ENDPOINT, create_admin());

        $response
            ->assertSuccessful()
            ->assertJsonPath('remove_plus', false)
            ->assertJsonPath('hide_plus_prompts', false)
            ->assertJsonPath('hide_attribution', false)
            ->assertJsonPath('hide_sponsorship_bar', false);

        foreach (self::SURFACES as $surface) {
            $response->assertJsonPath('ui.' . $surface, true);
        }
    }

    #[Test]
    public function hidesEverySurfaceWhenTheMasterSwitchIsOn(): void
    {
        Setting::set('remove_plus', array_merge(self::allSwitchesOff(), ['remove_plus' => true]));

        $response = $this->getAs(self::ENDPOINT, create_admin());

        $response->assertSuccessful();

        foreach (self::SURFACES as $surface) {
            $response->assertJsonPath('ui.' . $surface, false);
        }
    }

    #[Test]
    #[DataProvider('specificSwitches')]
    public function hidesOnlyTheSurfacesOwnedByASpecificSwitch(string $switch, array $hiddenSurfaces): void
    {
        Setting::set('remove_plus', array_merge(self::allSwitchesOff(), [$switch => true]));

        $response = $this->getAs(self::ENDPOINT, create_admin());

        $response->assertSuccessful();

        foreach (self::SURFACES as $surface) {
            $response->assertJsonPath('ui.' . $surface, !in_array($surface, $hiddenSurfaces, true));
        }
    }

    #[Test]
    public function persistsTheSwitchesAndReturnsTheResolvedShape(): void
    {
        $payload = [
            'remove_plus' => true,
            'hide_plus_prompts' => false,
            'hide_attribution' => true,
            'hide_sponsorship_bar' => false,
        ];

        $this
            ->putAs(self::ENDPOINT, $payload, create_admin())
            ->assertSuccessful()
            ->assertJsonPath('remove_plus', true)
            ->assertJsonPath('hide_attribution', true)
            ->assertJsonPath('ui.plus_upgrade', false)
            ->assertJsonPath('ui.plus_sponsorship_bar', false);

        self::assertSame($payload, Setting::get('remove_plus'));

        $this
            ->getAs(self::ENDPOINT, create_admin())
            ->assertSuccessful()
            ->assertJsonPath('remove_plus', true)
            ->assertJsonPath('hide_attribution', true);
    }

    #[Test]
    public function clearsTheStoredSettingWhenEverySwitchIsOff(): void
    {
        Setting::set('remove_plus', array_merge(self::allSwitchesOff(), ['remove_plus' => true]));

        $this
            ->putAs(self::ENDPOINT, self::allSwitchesOff(), create_admin())
            ->assertSuccessful()
            ->assertJsonPath('remove_plus', false)
            ->assertJsonPath('ui.plus_upgrade', true);

        self::assertNull(Setting::get('remove_plus'));
    }

    #[Test]
    public function requiresEverySwitchOnUpdate(): void
    {
        $this
            ->putAs(self::ENDPOINT, ['remove_plus' => true], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hide_plus_prompts', 'hide_attribution', 'hide_sponsorship_bar']);

        self::assertNull(Setting::get('remove_plus'));
    }

    #[Test]
    public function grantsAccessToUsersWhoOnlyHoldTheManageSettingsPermission(): void
    {
        $user = create_user();
        $user->givePermissionTo(Permission::MANAGE_SETTINGS);

        $this->getAs(self::ENDPOINT, $user)->assertSuccessful();

        $this
            ->putAs(self::ENDPOINT, array_merge(self::allSwitchesOff(), ['hide_attribution' => true]), $user)
            ->assertSuccessful()
            ->assertJsonPath('hide_attribution', true);
    }

    #[Test]
    public function deniesReadingToUsersWithoutTheManageSettingsPermission(): void
    {
        $this->getAs(self::ENDPOINT, create_user())->assertForbidden();
    }

    #[Test]
    public function deniesUpdatingToUsersWithoutTheManageSettingsPermission(): void
    {
        $this->putAs(self::ENDPOINT, self::allSwitchesOff(), create_user())->assertForbidden();

        self::assertNull(Setting::get('remove_plus'));
    }

    #[Test]
    public function deniesReadingToGuests(): void
    {
        $this->get(self::ENDPOINT)->assertForbidden();
    }

    #[Test]
    public function deniesUpdatingToGuests(): void
    {
        $this->put(self::ENDPOINT, self::allSwitchesOff())->assertForbidden();

        self::assertNull(Setting::get('remove_plus'));
    }

    #[Test]
    public function publishesTheEffectiveFlagsInTheInitialData(): void
    {
        Setting::set('remove_plus', array_merge(self::allSwitchesOff(), ['remove_plus' => true]));

        $response = $this->getAs('/api/data', create_user());

        $response->assertSuccessful();

        foreach (self::SURFACES as $surface) {
            $response->assertJsonPath('ui.' . $surface, false);
        }
    }

    #[Test]
    public function publishesAnEmptyUiMapWhenNothingIsCustomized(): void
    {
        $this->getAs('/api/data', create_user())->assertJsonPath('ui', []);
    }

    #[Test]
    public function preservesFlagsRegisteredByOtherSourcesInTheInitialData(): void
    {
        $this->app->make(UiFlagRegistry::class)->register(UiSurface::PLUS_UPGRADE, false);

        $this->getAs('/api/data', create_user())->assertSuccessful()->assertJsonPath('ui.plus_upgrade', false);

        Setting::set('remove_plus', array_merge(self::allSwitchesOff(), ['hide_plus_prompts' => true]));

        $this
            ->getAs('/api/data', create_user())
            ->assertSuccessful()
            ->assertJsonPath('ui.plus_upgrade', false)
            ->assertJsonPath('ui.plus_edition', false)
            ->assertJsonPath('ui.plus_support', false)
            ->assertJsonPath('ui.plus_attribution', true)
            ->assertJsonPath('ui.plus_release_notice', true)
            ->assertJsonPath('ui.plus_sponsorship_bar', true);
    }

    #[Test]
    public function keepsPlusCapabilitiesWhileTheLayerIsHidden(): void
    {
        config(['koel.force_plus_license' => true]);

        License::clearResolvedInstance('License');
        $this->app->forgetScopedInstances();

        Setting::set('remove_plus', array_merge(self::allSwitchesOff(), ['remove_plus' => true]));

        $this
            ->getAs('/api/data', create_user())
            ->assertSuccessful()
            ->assertJsonPath('koel_plus.active', true)
            ->assertJsonPath('koel_plus.forced', true)
            ->assertJsonPath('ui.plus_upgrade', false);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function specificSwitches(): array
    {
        return [
            'plus prompts' => ['hide_plus_prompts', ['plus_upgrade', 'plus_edition', 'plus_support']],
            'attribution' => ['hide_attribution', ['plus_attribution', 'plus_release_notice']],
            'sponsorship bar' => ['hide_sponsorship_bar', ['plus_sponsorship_bar']],
        ];
    }

    /**
     * @return array{
     *     remove_plus: false,
     *     hide_plus_prompts: false,
     *     hide_attribution: false,
     *     hide_sponsorship_bar: false,
     * }
     */
    private static function allSwitchesOff(): array
    {
        return [
            'remove_plus' => false,
            'hide_plus_prompts' => false,
            'hide_attribution' => false,
            'hide_sponsorship_bar' => false,
        ];
    }
}

<?php

namespace Tests\Feature\PromoBanners;

use App\Models\Setting;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\PromoBanners\Concerns\BuildsPromoBanners;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class PromoBannersSettingsTest extends TestCase
{
    use BuildsPromoBanners;

    private const string ENDPOINT = '/api/settings/promo-banners';

    private const array ADMIN_KEYS = [
        'id',
        'placement',
        'title',
        'body',
        'link_url',
        'link_label',
        'image',
        'image_url',
        'qr_mode',
        'qr_image',
        'qr_image_url',
        'audience',
        'starts_at',
        'ends_at',
        'enabled',
        'dismissible',
        'content_version',
    ];

    #[Test]
    public function deniesReadingToListUsersWithoutTheManageSettingsPermission(): void
    {
        $this->getAs(self::ENDPOINT, create_user())->assertForbidden();
    }

    #[Test]
    public function deniesUpdatingToUsersWithoutTheManageSettingsPermission(): void
    {
        $this->putAs(self::ENDPOINT, ['banners' => [self::bannerRow()]], create_user())->assertForbidden();

        self::assertNull(Setting::get('banners'));
    }

    #[Test]
    public function listsAnEmptyListWhenNothingIsStored(): void
    {
        $this->getAs(self::ENDPOINT, create_admin())->assertOk()->assertExactJson(['banners' => []]);
    }

    #[Test]
    public function listsEveryStoredBannerIncludingDisabledAndExpiredOnes(): void
    {
        Setting::set('banners', [
            self::bannerRow(['enabled' => false]),
            self::bannerRow([
                'placement' => 'footer_bar',
                'starts_at' => '2020-01-01T00:00',
                'ends_at' => '2020-01-02T00:00',
            ]),
        ]);

        $response = $this->getAs(self::ENDPOINT, create_admin())->assertOk();

        $response->assertJsonCount(2, 'banners');
        $response->assertJsonStructure(['banners' => [self::ADMIN_KEYS]]);
        $response->assertJsonPath('banners.0.enabled', false);
        $response->assertJsonPath('banners.1.starts_at', '2020-01-01T00:00');
        $response->assertJsonPath('banners.1.ends_at', '2020-01-02T00:00');
    }

    #[Test]
    public function ignoresMalformedStoredRows(): void
    {
        Setting::set('banners', [
            'not a row',
            ['placement' => 'unknown_placement'],
            self::bannerRow(['title' => 'Kept']),
        ]);

        $this
            ->getAs(self::ENDPOINT, create_admin())
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.title', 'Kept');
    }

    #[Test]
    public function createsBannersWithUlidsAndDefaults(): void
    {
        $row = self::bannerRow();
        unset($row['id'], $row['enabled'], $row['dismissible'], $row['qr_mode'], $row['audience']);
        unset($row['starts_at'], $row['ends_at']);

        $response = $this->putAs(self::ENDPOINT, ['banners' => [$row]], create_admin())->assertOk();

        $response->assertJsonPath('banners.0.placement', 'about_modal');
        $response->assertJsonPath('banners.0.enabled', false);
        $response->assertJsonPath('banners.0.dismissible', true);
        $response->assertJsonPath('banners.0.qr_mode', 'none');
        $response->assertJsonPath('banners.0.audience', 'all');
        $response->assertJsonPath('banners.0.starts_at', null);
        $response->assertJsonPath('banners.0.ends_at', null);
        $response->assertJsonPath('deactivatedIds', []);

        self::assertTrue(Str::isUlid((string) $response->json('banners.0.id')));
    }

    #[Test]
    public function keepsIdsStableAndOnlyRecomputesTheContentVersionWhenTheVisibleCopyChanges(): void
    {
        $admin = create_admin();

        $created = $this->putAs(self::ENDPOINT, ['banners' => [self::bannerRow(['id' => null])]], $admin)->assertOk();

        $id = (string) $created->json('banners.0.id');
        $version = (string) $created->json('banners.0.content_version');

        $unchanged = $this->putAs(self::ENDPOINT, ['banners' => [self::bannerRow(['id' => $id])]], $admin)->assertOk();

        self::assertSame($id, $unchanged->json('banners.0.id'));
        self::assertSame($version, $unchanged->json('banners.0.content_version'));

        $changed = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => $id, 'title' => 'New copy'])]],
            $admin,
        )->assertOk();

        $changedVersion = (string) $changed->json('banners.0.content_version');

        self::assertNotSame($version, $changedVersion);

        $withToggles = $this->putAs(
            self::ENDPOINT,
            [
                'banners' => [
                    self::bannerRow([
                        'id' => $id,
                        'title' => 'New copy',
                        'enabled' => false,
                        'starts_at' => '2026-01-01T00:00',
                        'ends_at' => '2026-02-01T00:00',
                    ]),
                ],
            ],
            $admin,
        )->assertOk();

        self::assertSame($changedVersion, $withToggles->json('banners.0.content_version'));
    }

    #[Test]
    public function deactivatesTheOtherActiveBannersOfTheSamePlacement(): void
    {
        $response = $this->putAs(
            self::ENDPOINT,
            [
                'banners' => [
                    self::bannerRow(['id' => null, 'title' => 'First']),
                    self::bannerRow(['id' => null, 'title' => 'Second']),
                    self::bannerRow(['id' => null, 'placement' => 'footer_bar', 'title' => 'Footer']),
                ],
            ],
            create_admin(),
        )->assertOk();

        $response->assertJsonPath('banners.0.enabled', true);
        $response->assertJsonPath('banners.1.enabled', false);
        $response->assertJsonPath('banners.2.enabled', true);
        self::assertSame([$response->json('banners.1.id')], $response->json('deactivatedIds'));
    }

    #[Test]
    public function replacesTheWholeList(): void
    {
        $admin = create_admin();

        $this
            ->putAs(self::ENDPOINT, ['banners' => [self::bannerRow(['id' => null])]], $admin)
            ->assertOk()
            ->assertJsonCount(1, 'banners');

        $this
            ->putAs(
                self::ENDPOINT,
                ['banners' => [self::bannerRow(['id' => null, 'placement' => 'footer_bar'])]],
                $admin,
            )
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.placement', 'footer_bar');

        $this
            ->getAs(self::ENDPOINT, $admin)
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.placement', 'footer_bar');
    }
}

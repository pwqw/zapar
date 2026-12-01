<?php

namespace Tests\Feature\PromoBanners;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\Feature\PromoBanners\Concerns\BuildsPromoBanners;
use Tests\TestCase;

use function Tests\create_guest;
use function Tests\create_user;

class PromoBannersPublicListTest extends TestCase
{
    use BuildsPromoBanners;
    use ConfiguresLegalSettings;

    private const string ENDPOINT = '/api/banners';

    private const array RUNTIME_KEYS = [
        'id',
        'placement',
        'title',
        'body',
        'link_url',
        'link_label',
        'image_url',
        'qr_mode',
        'qr_image_url',
        'content_version',
        'dismissible',
    ];

    #[Test]
    public function returnsAnEmptyListWhenNothingIsStored(): void
    {
        $this->get(self::ENDPOINT)->assertOk()->assertExactJson(['banners' => []]);
    }

    #[Test]
    public function returnsOnlyEligibleBannersInTheRuntimeShape(): void
    {
        Setting::set('banners', [
            self::bannerRow(['title' => 'Visible', 'image' => 'banner-a.webp']),
            self::bannerRow(['title' => 'Disabled', 'placement' => 'footer_bar', 'enabled' => false]),
            self::bannerRow(['title' => 'Expired', 'placement' => 'footer_bar', 'ends_at' => '2020-01-01T00:00']),
        ]);

        $response = $this->get(self::ENDPOINT)->assertOk()->assertJsonCount(1, 'banners');

        $response->assertJsonStructure(['banners' => [self::RUNTIME_KEYS]]);
        $response->assertJsonPath('banners.0.title', 'Visible');
        $response->assertJsonPath('banners.0.image_url', image_storage_url('banner-a.webp'));
        $response->assertJsonPath('banners.0.link_url', 'https://example.com/app');
        $response->assertJsonPath('banners.0.qr_image_url', null);
    }

    #[Test]
    public function returnsAtMostOneBannerPerPlacement(): void
    {
        Setting::set('banners', [
            self::bannerRow(['title' => 'First about']),
            self::bannerRow(['title' => 'Second about']),
            self::bannerRow(['title' => 'First footer', 'placement' => 'footer_bar']),
            self::bannerRow(['title' => 'Second footer', 'placement' => 'footer_bar']),
        ]);

        $this
            ->get(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(2, 'banners')
            ->assertJsonPath('banners.0.title', 'First about')
            ->assertJsonPath('banners.1.title', 'First footer');
    }

    #[Test]
    public function keepsBannersWhoseWindowEdgesMatchTheCurrentInstant(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-01 12:00:00'));

        Setting::set('banners', [
            self::bannerRow(['title' => 'Starts now', 'starts_at' => '2026-06-01T12:00']),
            self::bannerRow(['title' => 'Ends now', 'placement' => 'footer_bar', 'ends_at' => '2026-06-01T12:00']),
        ]);

        $this
            ->get(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(2, 'banners')
            ->assertJsonPath('banners.0.title', 'Starts now')
            ->assertJsonPath('banners.1.title', 'Ends now');
    }

    #[Test]
    public function hidesBannersOutsideTheirWindow(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-01 12:00:00'));

        Setting::set('banners', [
            self::bannerRow(['title' => 'Future', 'starts_at' => '2026-06-01T12:01']),
            self::bannerRow(['title' => 'Past', 'placement' => 'footer_bar', 'ends_at' => '2026-06-01T11:59']),
        ]);

        $this->get(self::ENDPOINT)->assertOk()->assertExactJson(['banners' => []]);
    }

    #[Test]
    public function servesTheAudienceOfTheVisitor(): void
    {
        Setting::set('banners', [
            self::bannerRow(['title' => 'Guests', 'audience' => 'guests']),
            self::bannerRow(['title' => 'Signed in', 'placement' => 'footer_bar', 'audience' => 'authenticated']),
            self::bannerRow(['title' => 'Everyone', 'audience' => 'all']),
        ]);

        $this
            ->get(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.title', 'Guests');

        $this
            ->getAs(self::ENDPOINT, create_user())
            ->assertOk()
            ->assertJsonCount(2, 'banners')
            ->assertJsonPath('banners.0.title', 'Signed in')
            ->assertJsonPath('banners.1.title', 'Everyone');
    }

    #[Test]
    public function treatsAnAnonymousSessionAsAGuest(): void
    {
        config(['koel.misc.allow_anonymous' => true]);
        $this->configureLegalSettings();

        Setting::set('banners', [
            self::bannerRow(['title' => 'Guests', 'audience' => 'guests']),
            self::bannerRow(['title' => 'Signed in', 'placement' => 'footer_bar', 'audience' => 'authenticated']),
        ]);

        $token = $this->postJson('api/me/anonymous', ['terms' => true, 'privacy' => true])->assertOk()->json('token');

        $this
            ->withToken($token)
            ->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.title', 'Guests');
    }

    #[Test]
    public function treatsAGuestRoleAccountAsAuthenticated(): void
    {
        Setting::set('banners', [
            self::bannerRow(['title' => 'Guests', 'audience' => 'guests']),
            self::bannerRow(['title' => 'Signed in', 'audience' => 'authenticated']),
        ]);

        $this
            ->getAs(self::ENDPOINT, create_guest())
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.title', 'Signed in');
    }
}

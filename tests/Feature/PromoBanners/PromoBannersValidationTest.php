<?php

namespace Tests\Feature\PromoBanners;

use App\Models\Setting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\PromoBanners\Concerns\BuildsPromoBanners;
use Tests\TestCase;

use function Tests\create_admin;

class PromoBannersValidationTest extends TestCase
{
    use BuildsPromoBanners;

    private const string ENDPOINT = '/api/settings/promo-banners';

    #[Test]
    #[DataProvider('unsafeLinks')]
    public function rejectsUnsafeLinks(string $url): void
    {
        $this
            ->putAs(self::ENDPOINT, ['banners' => [self::bannerRow(['link_url' => $url])]], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.link_url']);

        self::assertNull(Setting::get('banners'));
    }

    #[Test]
    public function acceptsInternalPathsAndAbsoluteHttpLinks(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'banners' => [
                        self::bannerRow(['id' => null, 'link_url' => '/store']),
                        self::bannerRow([
                            'id' => null,
                            'placement' => 'footer_bar',
                            'link_url' => 'https://example.com/app',
                        ]),
                    ],
                ],
                create_admin(),
            )
            ->assertOk()
            ->assertJsonPath('banners.0.link_url', '/store')
            ->assertJsonPath('banners.1.link_url', 'https://example.com/app');
    }

    #[Test]
    public function rejectsAGeneratedQrWithoutALink(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                ['banners' => [self::bannerRow(['link_url' => null, 'qr_mode' => 'generated'])]],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.link_url']);
    }

    #[Test]
    public function rejectsAnUploadedQrWithoutAnImage(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                ['banners' => [self::bannerRow(['qr_mode' => 'uploaded', 'qr_image' => null])]],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.qr_image']);
    }

    #[Test]
    public function rejectsAnEndDateBeforeTheStartDate(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'banners' => [
                        self::bannerRow(['starts_at' => '2026-06-01T12:00', 'ends_at' => '2026-06-01T11:59']),
                    ],
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.ends_at']);
    }

    #[Test]
    public function acceptsAnEndDateEqualToTheStartDate(): void
    {
        $this->putAs(
            self::ENDPOINT,
            [
                'banners' => [
                    self::bannerRow([
                        'id' => null,
                        'starts_at' => '2026-06-01T12:00',
                        'ends_at' => '2026-06-01T12:00',
                    ]),
                ],
            ],
            create_admin(),
        )->assertOk();
    }

    #[Test]
    public function rejectsDatesOutsideTheLocalDateTimeFormat(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                ['banners' => [self::bannerRow(['starts_at' => '2026-06-01 12:00'])]],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.starts_at']);
    }

    #[Test]
    public function rejectsFieldsOverTheirMaximumLength(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'banners' => [
                        self::bannerRow([
                            'title' => str_repeat('a', 121),
                            'body' => str_repeat('b', 1001),
                            'link_label' => str_repeat('c', 61),
                        ]),
                    ],
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.title', 'banners.0.body', 'banners.0.link_label']);
    }

    #[Test]
    public function rejectsUnknownEnumValues(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'banners' => [
                        self::bannerRow(['placement' => 'somewhere', 'qr_mode' => 'remote', 'audience' => 'everyone']),
                    ],
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.placement', 'banners.0.qr_mode', 'banners.0.audience']);
    }

    #[Test]
    public function rejectsAPayloadWithoutBanners(): void
    {
        $this
            ->putAs(self::ENDPOINT, [], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners']);
    }

    #[Test]
    public function rejectsInvalidImages(): void
    {
        $this
            ->putAs(
                self::ENDPOINT,
                ['banners' => [self::bannerRow(['image' => 'data:image/png;base64,' . base64_encode('not an image')])]],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.image']);

        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'banners' => [
                        self::bannerRow([
                            'qr_mode' => 'uploaded',
                            'qr_image' => 'data:image/svg+xml;base64,' . base64_encode('<svg></svg>'),
                        ]),
                    ],
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.0.qr_image']);
    }

    #[Test]
    public function namesEachRowInTheValidationMessage(): void
    {
        $response = $this
            ->putAs(
                self::ENDPOINT,
                ['banners' => [self::bannerRow(), self::bannerRow(['title' => ''])]],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['banners.1.title']);

        $errors = $response->json('errors');
        $error = (string) ($errors['banners.1.title'][0] ?? '');

        self::assertStringContainsString('Title #2', $error);
    }

    /** @return array<string, array{string}> */
    public static function unsafeLinks(): array
    {
        return [
            'javascript' => ['javascript:alert(1)'],
            'data' => ['data:text/html;base64,PHNjcmlwdD4='],
            'vbscript' => ['vbscript:msgbox(1)'],
            'file' => ['file:///etc/passwd'],
            'protocol relative' => ['//example.com/path'],
            'credentials' => ['https://user:pass@example.com'],
            'backslash' => ['https://example.com\\evil'],
            'space' => ['https://example.com/a b'],
            'no scheme' => ['example.com/path'],
        ];
    }
}

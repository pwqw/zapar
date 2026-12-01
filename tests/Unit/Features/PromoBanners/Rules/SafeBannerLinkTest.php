<?php

namespace Tests\Unit\Features\PromoBanners\Rules;

use App\Features\PromoBanners\Rules\SafeBannerLink;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SafeBannerLinkTest extends TestCase
{
    #[Test]
    #[DataProvider('acceptedLinks')]
    public function acceptsSafeLinks(string $url): void
    {
        self::assertTrue(self::validator($url)->passes());
    }

    #[Test]
    #[DataProvider('rejectedLinks')]
    public function rejectsUnsafeLinksWithATranslatedMessage(string $url, string $messageKey): void
    {
        $validator = self::validator($url);

        self::assertTrue($validator->fails());
        self::assertSame(__('promo-banners::messages.' . $messageKey), $validator->errors()->first('link'));
    }

    #[Test]
    public function acceptsAMissingLink(): void
    {
        self::assertTrue(SafeBannerLink::isValid(null));
        self::assertTrue(SafeBannerLink::isValid(''));
    }

    /** @return array<string, array{string}> */
    public static function acceptedLinks(): array
    {
        return [
            'absolute https' => ['https://example.com/app'],
            'absolute http' => ['http://example.com/app'],
            'uppercase scheme' => ['HTTPS://Example.com/App'],
            'site path' => ['/store'],
            'nested site path' => ['/store/app?lang=en'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function rejectedLinks(): array
    {
        return [
            'javascript scheme' => ['javascript:alert(1)', 'link_scheme'],
            'data scheme' => ['data:text/html,hi', 'link_scheme'],
            'vbscript scheme' => ['vbscript:msgbox(1)', 'link_scheme'],
            'file scheme' => ['file:///etc/passwd', 'link_scheme'],
            'ftp scheme' => ['ftp://example.com', 'link_scheme'],
            'protocol relative' => ['//example.com/path', 'link_protocol_relative'],
            'credentials' => ['https://user:pass@example.com', 'link_credentials'],
            'username only' => ['https://user@example.com', 'link_credentials'],
            'garbage' => ['example.com/path', 'link_invalid'],
            'missing host' => ['https://', 'link_invalid'],
            'whitespace' => ['/store page', 'link_invalid'],
            'backslash' => ['https://example.com\\evil', 'link_invalid'],
        ];
    }

    private static function validator(string $url): ValidatorInstance
    {
        return Validator::make(['link' => $url], ['link' => [new SafeBannerLink()]]);
    }
}

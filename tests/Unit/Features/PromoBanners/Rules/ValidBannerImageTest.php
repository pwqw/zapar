<?php

namespace Tests\Unit\Features\PromoBanners\Rules;

use App\Features\PromoBanners\Rules\ValidBannerImage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\minimal_base64_encoded_image;

class ValidBannerImageTest extends TestCase
{
    #[Test]
    public function acceptsAMissingImage(): void
    {
        self::assertTrue(self::validator(null)->passes());
        self::assertTrue(self::validator('')->passes());
    }

    #[Test]
    public function acceptsAStoredFileName(): void
    {
        self::assertTrue(self::validator('banner-01ARZ3NDEKTSV4RRFFQ69G5FAV.webp')->passes());
    }

    #[Test]
    public function acceptsAPngDataUrl(): void
    {
        self::assertTrue(self::validator(minimal_base64_encoded_image())->passes());
    }

    #[Test]
    public function rejectsANonImageDataUrl(): void
    {
        $validator = self::validator('data:image/png;base64,' . base64_encode('not an image'));

        self::assertTrue($validator->fails());
        self::assertSame(__('promo-banners::messages.invalid_image'), $validator->errors()->first('image'));
    }

    #[Test]
    public function rejectsAnSvgDataUrl(): void
    {
        self::assertTrue(self::validator('data:image/svg+xml;base64,' . base64_encode('<svg></svg>'))->fails());
    }

    #[Test]
    public function rejectsAnImageOverTheSizeLimit(): void
    {
        $prefix = 'data:image/png;base64,';
        $bytes = base64_decode(substr(minimal_base64_encoded_image(), strlen($prefix)), true) ?: '';

        $oversized = $prefix . base64_encode($bytes . str_repeat("\0", 5 * 1024 * 1024));

        self::assertTrue(self::validator($oversized)->fails());
    }

    private static function validator(mixed $value): ValidatorInstance
    {
        return Validator::make(['image' => $value], ['image' => [new ValidBannerImage()]]);
    }
}

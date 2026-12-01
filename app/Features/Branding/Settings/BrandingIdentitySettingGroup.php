<?php

namespace App\Features\Branding\Settings;

use App\Features\Branding\Rules\ValidBrandingImage;
use App\Features\Branding\Rules\ValidFaviconImage;
use App\Features\Branding\Services\BrandingIdentityService;
use App\Settings\Contracts\SettingGroup;
use Illuminate\Validation\Rule;

class BrandingIdentitySettingGroup implements SettingGroup
{
    private const int MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    private const int MAX_FAVICON_BYTES = 512 * 1024;

    public function __construct(
        private readonly BrandingIdentityService $service,
    ) {}

    public function key(): string
    {
        return 'branding-identity';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'name' => [Rule::required(), Rule::string()->max(100)],
            'description' => [Rule::nullable(), Rule::string()->max(255)],
            'accent_color' => [
                Rule::nullable(),
                Rule::string(),
                Rule::regex('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'),
            ],
            'logo' => [
                Rule::nullable(),
                Rule::string(),
                new ValidBrandingImage(allowSvg: true, maxBytes: self::MAX_IMAGE_BYTES),
            ],
            'cover' => [
                Rule::nullable(),
                Rule::string(),
                new ValidBrandingImage(allowSvg: true, maxBytes: self::MAX_IMAGE_BYTES),
            ],
            'favicon' => [
                Rule::nullable(),
                Rule::string(),
                new ValidFaviconImage(maxBytes: self::MAX_FAVICON_BYTES),
            ],
            'share_image' => [
                Rule::nullable(),
                Rule::string(),
                new ValidBrandingImage(allowSvg: false, maxBytes: self::MAX_IMAGE_BYTES),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'accent_color.regex' => __('branding::messages.invalid_color'),
        ];
    }

    /** @inheritdoc */
    public function read(): array
    {
        return $this->service->resolved();
    }

    /** @inheritdoc */
    public function write(array $payload): void
    {
        $this->service->store($payload);
    }
}

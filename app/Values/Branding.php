<?php

namespace App\Values;

use App\Helpers\HexColor;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\URL;

final class Branding implements Arrayable
{
    private function __construct(
        public readonly string $name,
        public ?string $logo,
        public ?string $cover,
        public ?string $favicon = null,
        public ?string $description = null,
        public ?string $shareImage = null,
        public ?string $accentColor = null,
    ) {
        if ($logo && !URL::isValidUrl($logo)) {
            $this->logo = image_storage_url($logo);
        }

        if ($cover && !URL::isValidUrl($cover)) {
            $this->cover = image_storage_url($cover);
        }

        if ($favicon && !URL::isValidUrl($favicon)) {
            $this->favicon = image_storage_url($favicon);
        }

        if ($shareImage && !URL::isValidUrl($shareImage)) {
            $this->shareImage = image_storage_url($shareImage);
        }
    }

    public static function make(
        ?string $name = null,
        ?string $logo = null,
        ?string $cover = null,
        ?string $favicon = null,
        ?string $description = null,
        ?string $shareImage = null,
        ?string $accentColor = null,
    ): self {
        return self::fromArray([
            'name' => $name ?: config('app.name'),
            'logo' => $logo,
            'cover' => $cover,
            'favicon' => $favicon,
            'description' => $description,
            'share_image' => $shareImage,
            'accent_color' => $accentColor,
        ]);
    }

    public static function fromArray(array $settings): self
    {
        return new self(
            name: $settings['name'] ?? config('app.name'),
            logo: self::stringOrNull($settings, 'logo'),
            cover: self::stringOrNull($settings, 'cover'),
            favicon: self::stringOrNull($settings, 'favicon'),
            description: self::stringOrNull($settings, 'description'),
            shareImage: self::stringOrNull($settings, 'share_image'),
            accentColor: HexColor::normalize(self::stringOrNull($settings, 'accent_color')),
        );
    }

    private static function stringOrNull(array $settings, string $key): ?string
    {
        $value = $settings[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /** @inheritdoc */
    public function toArray(): array
    {
        $array = [
            'name' => $this->name,
            'logo' => $this->logo,
            'cover' => $this->cover,
        ];

        foreach ([
            'favicon' => $this->favicon,
            'description' => $this->description,
            'share_image' => $this->shareImage,
            'accent_color' => $this->accentColor,
        ] as $key => $value) {
            if ($value === null) {
                continue;
            }

            $array[$key] = $value;
        }

        return $array;
    }

    public function withLogo(?string $logo): self
    {
        return new self(
            name: $this->name,
            logo: $logo,
            cover: $this->cover,
            favicon: $this->favicon,
            description: $this->description,
            shareImage: $this->shareImage,
            accentColor: $this->accentColor,
        );
    }

    public function withoutLogo(): self
    {
        return new self(
            name: $this->name,
            logo: null,
            cover: $this->cover,
            favicon: $this->favicon,
            description: $this->description,
            shareImage: $this->shareImage,
            accentColor: $this->accentColor,
        );
    }

    public function withName(string $name): self
    {
        return new self(
            name: $name,
            logo: $this->logo,
            cover: $this->cover,
            favicon: $this->favicon,
            description: $this->description,
            shareImage: $this->shareImage,
            accentColor: $this->accentColor,
        );
    }

    public function withCover(string $cover): self
    {
        return new self(
            name: $this->name,
            logo: $this->logo,
            cover: $cover,
            favicon: $this->favicon,
            description: $this->description,
            shareImage: $this->shareImage,
            accentColor: $this->accentColor,
        );
    }

    public function withoutCover(): self
    {
        return new self(
            name: $this->name,
            logo: $this->logo,
            cover: null,
            favicon: $this->favicon,
            description: $this->description,
            shareImage: $this->shareImage,
            accentColor: $this->accentColor,
        );
    }
}

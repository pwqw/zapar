<?php

namespace App\Features\PromoBanners\Values;

use Carbon\CarbonImmutable;

/**
 * Typed reads over a raw banner row, so the value object never has to inspect the array shape itself.
 */
final readonly class BannerData
{
    /** @param array<array-key, mixed> $row */
    private function __construct(
        private array $row,
    ) {}

    /** @param array<array-key, mixed> $row */
    public static function make(array $row): self
    {
        return new self($row);
    }

    public function text(string $key): string
    {
        return $this->nullableText($key) ?? '';
    }

    public function nullableText(string $key): ?string
    {
        $value = $this->row[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    public function boolean(string $key, bool $default): bool
    {
        $value = $this->row[$key] ?? null;

        return is_bool($value) ? $value : $default;
    }

    /**
     * @param list<string> $allowed
     */
    public function oneOf(string $key, array $allowed, string $default): string
    {
        $value = $this->row[$key] ?? null;

        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }

    public function date(string $key): ?CarbonImmutable
    {
        return BannerDate::parse($this->row[$key] ?? null);
    }
}

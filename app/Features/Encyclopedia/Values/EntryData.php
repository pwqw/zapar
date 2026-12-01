<?php

namespace App\Features\Encyclopedia\Values;

use App\Features\Encyclopedia\Enums\Provider;

final readonly class EntryData
{
    /**
     * @param array<int, array{title: string, duration: int|null}> $tracks
     */
    private function __construct(
        public string $text,
        public ?string $sourceUrl,
        public Provider $provider,
        public ?string $imageUrl,
        public array $tracks,
    ) {}

    /**
     * @param array<int, array{title: string, duration: int|null}> $tracks
     */
    public static function make(
        string $text,
        ?string $sourceUrl,
        Provider $provider,
        ?string $imageUrl = null,
        array $tracks = [],
    ): self {
        return new self($text, $sourceUrl, $provider, $imageUrl, $tracks);
    }
}

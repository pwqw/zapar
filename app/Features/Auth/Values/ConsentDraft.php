<?php

namespace App\Features\Auth\Values;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Support\Arrayable;

/**
 * @implements Arrayable<string, mixed>
 */
final readonly class ConsentDraft implements Arrayable
{
    /**
     * @param list<ConsentDocument> $documents
     */
    private function __construct(
        public array $documents,
        public ?string $version,
        public string $fingerprint,
        public CarbonImmutable $acceptedAt,
        public ConsentSource $source,
    ) {}

    /**
     * @param list<ConsentDocument> $documents
     */
    public static function make(
        array $documents,
        ?string $version,
        string $fingerprint,
        CarbonImmutable $acceptedAt,
        ConsentSource $source,
    ): self {
        return new self(
            documents: $documents,
            version: $version,
            fingerprint: $fingerprint,
            acceptedAt: $acceptedAt,
            source: $source,
        );
    }

    /** @inheritdoc */
    public function toArray(): array
    {
        return [
            'documents' => array_map(
                static fn (ConsentDocument $document): string => $document->toApiValue(),
                $this->documents,
            ),
            'version' => $this->version,
            'fingerprint' => $this->fingerprint,
            'accepted_at' => $this->acceptedAt->toIso8601String(),
            'source' => $this->source->toApiValue(),
        ];
    }
}

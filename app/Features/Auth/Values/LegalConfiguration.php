<?php

namespace App\Features\Auth\Values;

use App\Features\Auth\Rules\LegalUrl;
use Illuminate\Contracts\Support\Arrayable;

/**
 * @implements Arrayable<string, mixed>
 */
final readonly class LegalConfiguration implements Arrayable
{
    public const string LINK_OK = 'ok';
    public const string LINK_MISSING = 'missing';
    public const string LINK_INVALID = 'invalid';

    private function __construct(
        public ?string $termsUrl,
        public ?string $privacyUrl,
        public ?string $termsText,
        public ?string $privacyText,
        public ?string $version,
        public string $termsState,
        public string $privacyState,
    ) {}

    public static function make(
        ?string $termsUrl = null,
        ?string $privacyUrl = null,
        ?string $termsText = null,
        ?string $privacyText = null,
        ?string $version = null,
    ): self {
        return new self(
            termsUrl: $termsUrl,
            privacyUrl: $privacyUrl,
            termsText: $termsText,
            privacyText: $privacyText,
            version: $version,
            termsState: self::linkState($termsUrl),
            privacyState: self::linkState($privacyUrl),
        );
    }

    public function isConfigured(): bool
    {
        return $this->termsState === self::LINK_OK && $this->privacyState === self::LINK_OK;
    }

    public function fingerprint(): string
    {
        return hash('sha256', implode("\n", [
            $this->termsUrl ?? '',
            $this->termsText ?? '',
            $this->privacyUrl ?? '',
            $this->privacyText ?? '',
            $this->version ?? '',
        ]));
    }

    /** @inheritdoc */
    public function toArray(): array
    {
        return [
            'configured' => $this->isConfigured(),
            'version' => $this->version,
            'fingerprint' => $this->fingerprint(),
            'links' => [
                'terms' => [
                    'url' => $this->termsUrl,
                    'state' => $this->termsState,
                ],
                'privacy' => [
                    'url' => $this->privacyUrl,
                    'state' => $this->privacyState,
                ],
            ],
            'texts' => [
                'terms' => $this->termsText,
                'privacy' => $this->privacyText,
            ],
        ];
    }

    private static function linkState(?string $url): string
    {
        if ($url === null || trim($url) === '') {
            return self::LINK_MISSING;
        }

        return LegalUrl::isValid($url) ? self::LINK_OK : self::LINK_INVALID;
    }
}

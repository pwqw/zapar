<?php

namespace App\Features\Auth\Services;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Repositories\ConsentRepository;
use App\Features\Auth\Settings\LegalSettingGroup;
use App\Features\Auth\Values\ConsentDraft;
use App\Features\Auth\Values\LegalConfiguration;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConsentService
{
    public function __construct(
        private readonly ConsentRepository $repository,
        private readonly LegalSettingGroup $settingGroup,
        #[Config('koel.legal.terms_url')]
        private readonly ?string $termsUrlDefault = null,
        #[Config('koel.legal.privacy_url')]
        private readonly ?string $privacyUrlDefault = null,
        #[Config('koel.legal.version')]
        private readonly ?string $versionDefault = null,
    ) {}

    public function configuration(): LegalConfiguration
    {
        $stored = $this->settingGroup->read();

        return LegalConfiguration::make(
            termsUrl: self::preferStored(Arr::get($stored, 'terms_url'), $this->termsUrlDefault),
            privacyUrl: self::preferStored(Arr::get($stored, 'privacy_url'), $this->privacyUrlDefault),
            termsText: self::preferStored(Arr::get($stored, 'terms_text'), null),
            privacyText: self::preferStored(Arr::get($stored, 'privacy_text'), null),
            version: self::preferStored(Arr::get($stored, 'version'), $this->versionDefault),
        );
    }

    public function assertConfigured(): void
    {
        $this->throwIfNotConfigured($this->configuration());
    }

    public function isPending(User $user): bool
    {
        $configuration = $this->configuration();

        if (!$configuration->isConfigured()) {
            return false;
        }

        return $this->hasMissingDocuments($user, $configuration);
    }

    /** @return list<ConsentDocument> */
    public function pendingDocuments(User $user): array
    {
        return $this->missingDocumentsForFingerprint($user, $this->configuration()->fingerprint());
    }

    public function recordAcceptance(User $user, ConsentSource $source): void
    {
        $configuration = $this->configuration();
        $this->throwIfNotConfigured($configuration);

        $fingerprint = $configuration->fingerprint();
        $acceptedAt = now();

        DB::transaction(function () use ($user, $configuration, $fingerprint, $source, $acceptedAt): void {
            foreach (ConsentDocument::cases() as $document) {
                $this->createAcceptance($user, $document, $fingerprint, $configuration->version, $source, $acceptedAt);
            }
        });
    }

    public function acceptAsDraft(ConsentSource $source): ConsentDraft
    {
        $configuration = $this->configuration();
        $this->throwIfNotConfigured($configuration);

        return ConsentDraft::make(
            documents: ConsentDocument::cases(),
            version: $configuration->version,
            fingerprint: $configuration->fingerprint(),
            acceptedAt: now()->toImmutable(),
            source: $source,
        );
    }

    public function transferDraft(User $user, ConsentDraft $draft): void
    {
        if ($draft->fingerprint !== $this->configuration()->fingerprint()) {
            return;
        }

        DB::transaction(function () use ($user, $draft): void {
            foreach ($draft->documents as $document) {
                if ($this->repository->existsWithFingerprint($user, $document, $draft->fingerprint)) {
                    continue;
                }

                $this->createAcceptance(
                    $user,
                    $document,
                    $draft->fingerprint,
                    $draft->version,
                    $draft->source,
                    $draft->acceptedAt,
                );
            }
        });
    }

    private function hasMissingDocuments(User $user, LegalConfiguration $configuration): bool
    {
        if (!$this->repository->hasAnyForUser($user)) {
            return false;
        }

        return $this->missingDocumentsForFingerprint($user, $configuration->fingerprint()) !== [];
    }

    /**
     * @return list<ConsentDocument>
     */
    private function missingDocumentsForFingerprint(User $user, string $fingerprint): array
    {
        return array_values(array_filter(
            ConsentDocument::cases(),
            fn (ConsentDocument $document): bool => !$this->repository->existsWithFingerprint(
                $user,
                $document,
                $fingerprint,
            ),
        ));
    }

    private function throwIfNotConfigured(LegalConfiguration $configuration): void
    {
        $messageKey = match (true) {
            $configuration->termsState === LegalConfiguration::LINK_MISSING,
            $configuration->privacyState === LegalConfiguration::LINK_MISSING,
                => 'app.consent_links_missing',
            $configuration->termsState === LegalConfiguration::LINK_INVALID => 'app.consent_terms_link_invalid',
            $configuration->privacyState === LegalConfiguration::LINK_INVALID => 'app.consent_privacy_link_invalid',
            default => null,
        };

        $exception = $messageKey === null ? null : ValidationException::withMessages(['consent' => __($messageKey)]);

        throw_if($exception !== null, $exception);
    }

    private function createAcceptance(
        User $user,
        ConsentDocument $document,
        string $fingerprint,
        ?string $version,
        ConsentSource $source,
        CarbonInterface $acceptedAt,
    ): void {
        ConsentAcceptance::query()->create([
            'user_id' => $user->id,
            'document' => $document,
            'version' => $version,
            'fingerprint' => $fingerprint,
            'source' => $source,
            'accepted_at' => $acceptedAt,
        ]);
    }

    private static function preferStored(mixed $stored, ?string $default): ?string
    {
        if (is_string($stored) && trim($stored) !== '') {
            return $stored;
        }

        return is_string($default) && trim($default) !== '' ? $default : null;
    }
}

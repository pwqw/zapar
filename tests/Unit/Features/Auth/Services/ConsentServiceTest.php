<?php

namespace Tests\Unit\Features\Auth\Services;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Services\ConsentService;
use App\Models\Setting;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class ConsentServiceTest extends TestCase
{
    private ConsentService $service;

    public function setUp(): void
    {
        parent::setUp();

        Setting::set('legal_terms_url', '/terms');
        Setting::set('legal_privacy_url', '/privacy');
        Setting::set('legal_version', '2026-11');

        $this->service = app(ConsentService::class);
    }

    #[Test]
    public function recordsAnAcceptanceForGoogle(): void
    {
        $user = create_user();

        $this->service->recordAcceptance($user, ConsentSource::GOOGLE);

        $this->assertRecords($user, ConsentSource::GOOGLE);
    }

    #[Test]
    public function recordsAnAcceptanceForInvitation(): void
    {
        $user = create_user();

        $this->service->recordAcceptance($user, ConsentSource::INVITATION);

        $this->assertRecords($user, ConsentSource::INVITATION);
    }

    #[Test]
    public function transfersAnAnonymousDraft(): void
    {
        $user = create_user();
        $draft = $this->service->acceptAsDraft(ConsentSource::ANONYMOUS);

        $this->service->transferDraft($user, $draft);

        $this->assertRecords($user, ConsentSource::ANONYMOUS);
    }

    #[Test]
    public function doesNotDuplicateAFingerprintTheAccountAlreadyAccepted(): void
    {
        $user = create_user();
        $this->service->recordAcceptance($user, ConsentSource::UPDATE);
        $draft = $this->service->acceptAsDraft(ConsentSource::ANONYMOUS);

        $this->service->transferDraft($user, $draft);

        $this->assertRecords($user, ConsentSource::UPDATE);
    }

    #[Test]
    public function discardsADraftWhenTheFingerprintChanged(): void
    {
        $user = create_user();
        $draft = $this->service->acceptAsDraft(ConsentSource::ANONYMOUS);

        Setting::set('legal_version', '2027-01');
        $this->service->transferDraft($user, $draft);

        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function isNotPendingWithoutAnyAcceptance(): void
    {
        $user = create_user();

        self::assertFalse($this->service->isPending($user));
    }

    #[Test]
    public function isPendingWhenTheStoredAcceptanceUsesAnOlderFingerprint(): void
    {
        $user = create_user();
        $this->service->recordAcceptance($user, ConsentSource::UPDATE);

        Setting::set('legal_version', '2027-01');

        self::assertTrue($this->service->isPending($user));
    }

    #[Test]
    public function isNotPendingWhenTheConfigurationIsMissing(): void
    {
        Setting::set('legal_terms_url', null);
        Setting::set('legal_privacy_url', null);

        $user = create_user();

        self::assertFalse($this->service->isPending($user));
        self::assertEqualsCanonicalizing(ConsentDocument::cases(), $this->service->pendingDocuments($user));
    }

    private function assertRecords(User $user, ConsentSource $source): void
    {
        $fingerprint = $this->service->configuration()->fingerprint();
        $acceptances = ConsentAcceptance::query()->where('user_id', $user->id)->get();

        self::assertCount(2, $acceptances);
        self::assertEqualsCanonicalizing(ConsentDocument::cases(), $acceptances->pluck('document')->all());

        foreach ($acceptances as $acceptance) {
            self::assertSame($fingerprint, $acceptance->fingerprint);
            self::assertSame($source, $acceptance->source);
        }

        self::assertFalse($this->service->isPending($user));
    }
}

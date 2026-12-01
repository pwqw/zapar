<?php

namespace Tests\Feature\Consent;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Services\ConsentService;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class ConsentHistoryTest extends TestCase
{
    use ConfiguresLegalSettings;

    #[Test]
    public function recordsTwoRowsWithTheCurrentFingerprintVersionAndTimestamp(): void
    {
        $version = '2026-11';
        $this->configureLegalSettings(version: $version);

        $user = create_user();
        $before = now()->subSecond();
        $this->acceptConsent($user);

        $fingerprint = app(ConsentService::class)->configuration()->fingerprint();
        $acceptances = ConsentAcceptance::query()->where('user_id', $user->id)->get();
        $acceptance = $acceptances->first();

        self::assertCount(2, $acceptances);
        self::assertNotNull($acceptance);
        self::assertEqualsCanonicalizing(ConsentDocument::cases(), $acceptances->pluck('document')->all());
        self::assertSame($fingerprint, $acceptance->fingerprint);
        self::assertSame($version, $acceptance->version);
        self::assertTrue($acceptance->accepted_at->greaterThanOrEqualTo($before));
        self::assertSame(ConsentSource::UPDATE, $acceptance->source);
    }

    #[Test]
    public function listsAcceptancesFilteredByEmailAndPaginated(): void
    {
        $this->configureLegalSettings();

        $user = create_user();
        $this->acceptConsent($user);

        $admin = create_admin();
        $this->app['auth']->forgetGuards();

        $filtered = $this
            ->getAs('/api/settings/legal/acceptances?email=' . urlencode($user->email), $admin)
            ->assertSuccessful()
            ->assertJsonCount(2, 'data');

        /** @var list<array{account: array{email: string}, document: string, source: string}> $rows */
        $rows = $filtered->json('data');

        foreach ($rows as $row) {
            self::assertSame($user->email, $row['account']['email']);
            self::assertSame(ConsentSource::UPDATE->toApiValue(), $row['source']);
        }

        self::assertEqualsCanonicalizing(
            array_map(
                static fn (ConsentDocument $document): string => $document->toApiValue(),
                ConsentDocument::cases(),
            ),
            array_column($rows, 'document'),
        );

        $this
            ->getAs('/api/settings/legal/acceptances?email=' . urlencode('nobody@example.com'), $admin)
            ->assertSuccessful()
            ->assertJsonCount(0, 'data');

        $this
            ->getAs('/api/settings/legal/acceptances?per_page=1&page=2', $admin)
            ->assertSuccessful()
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('current_page', 2)
            ->assertJsonCount(1, 'data');
    }

    #[Test]
    public function requiresTheManageSettingsPermission(): void
    {
        $this->getAs('/api/settings/legal/acceptances', create_user())->assertForbidden();
    }

    private function acceptConsent(User $user): void
    {
        $this->app['auth']->forgetGuards();

        $this->postAs(
            '/api/consent/accept',
            [
                'terms' => true,
                'privacy' => true,
            ],
            $user,
        )->assertSuccessful();
    }
}

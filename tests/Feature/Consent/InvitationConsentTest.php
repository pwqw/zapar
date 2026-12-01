<?php

namespace Tests\Feature\Consent;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Services\ConsentService;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class InvitationConsentTest extends TestCase
{
    use ConfiguresLegalSettings;

    /** @return array<string, array{array<string, bool>, list<string>}> */
    public static function incompleteConsents(): array
    {
        return [
            'terms only' => [['accept_terms' => true], ['accept_privacy']],
            'privacy only' => [['accept_privacy' => true], ['accept_terms']],
        ];
    }

    #[Test]
    public function createsTheAccountAndRecordsBothConsents(): void
    {
        $this->configureLegalSettings();
        $prospect = $this->createProspect();

        $this->json('post', '/api/invitations/accept', [
            'token' => $prospect->invitation_token,
            'name' => 'Bruce Dickinson',
            'password' => 'SuperSecretPassword',
            'accept_terms' => true,
            'accept_privacy' => true,
        ])->assertSuccessful();

        $prospect->refresh();
        self::assertFalse($prospect->is_prospect);

        $fingerprint = app(ConsentService::class)->configuration()->fingerprint();

        $this->assertDatabaseCount('consent_acceptances', 2);

        foreach (ConsentDocument::cases() as $document) {
            $this->assertDatabaseHas(ConsentAcceptance::class, [
                'user_id' => $prospect->id,
                'document' => $document->value,
                'fingerprint' => $fingerprint,
                'source' => ConsentSource::INVITATION->value,
            ]);
        }
    }

    /**
     * @param array<string, bool> $consents
     * @param list<string> $missing
     */
    #[Test]
    #[DataProvider('incompleteConsents')]
    public function rejectsTheInvitationWithoutBothConsents(array $consents, array $missing): void
    {
        $this->configureLegalSettings();
        $prospect = $this->createProspect();
        $userCount = User::query()->count();

        $this
            ->json('post', '/api/invitations/accept', [
                'token' => $prospect->invitation_token,
                'name' => 'Bruce Dickinson',
                'password' => 'SuperSecretPassword',
                ...$consents,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(array_fill_keys($missing, __('app.consent_accept_all_required')));

        self::assertSame($userCount, User::query()->count());
        self::assertTrue($prospect->refresh()->is_prospect);
        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function rejectsTheInvitationWhenTheLegalLinksAreMissing(): void
    {
        $prospect = $this->createProspect();
        $userCount = User::query()->count();

        $this
            ->json('post', '/api/invitations/accept', [
                'token' => $prospect->invitation_token,
                'name' => 'Bruce Dickinson',
                'password' => 'SuperSecretPassword',
                'accept_terms' => true,
                'accept_privacy' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consent' => __('app.consent_links_missing')]);

        self::assertSame($userCount, User::query()->count());
        self::assertTrue($prospect->refresh()->is_prospect);
        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function rejectsTheInvitationWhenAStoredLinkIsInvalid(): void
    {
        Setting::set('legal_terms_url', 'javascript:alert(1)');
        Setting::set('legal_privacy_url', '/privacy');

        $prospect = $this->createProspect();

        $this
            ->json('post', '/api/invitations/accept', [
                'token' => $prospect->invitation_token,
                'name' => 'Bruce Dickinson',
                'password' => 'SuperSecretPassword',
                'accept_terms' => true,
                'accept_privacy' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consent' => __('app.consent_terms_link_invalid')]);

        self::assertTrue($prospect->refresh()->is_prospect);
        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function adminCreatedAccountsAreNotPendingWithoutAcceptanceHistory(): void
    {
        $this->configureLegalSettings();
        $user = create_user();

        $this
            ->getAs('/api/consent/status', $user)
            ->assertSuccessful()
            ->assertJsonPath('pending', false)
            ->assertJsonPath('required', array_map(
                static fn (ConsentDocument $document): string => $document->toApiValue(),
                ConsentDocument::cases(),
            ));

        $this->putAs('/api/me', ['name' => 'New Name', 'email' => $user->email], $user)->assertSuccessful();

        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function recordsAnAcceptanceForAdminCreatedAccountsThroughTheApi(): void
    {
        $email = 'new-admin@koel.test';

        $this->postAs(
            'api/users',
            [
                'name' => 'New Admin',
                'email' => $email,
                'password' => 'secret',
                'role' => 'admin',
            ],
            create_admin(),
        )->assertSuccessful();

        $this->configureLegalSettings();

        /** @var User $created */
        $created = User::query()->firstWhere('email', $email);
        $this->app['auth']->forgetGuards();

        $this
            ->getAs('/api/consent/status', $created)
            ->assertSuccessful()
            ->assertJsonPath('pending', false)
            ->assertJsonPath('required', array_map(
                static fn (ConsentDocument $document): string => $document->toApiValue(),
                ConsentDocument::cases(),
            ));

        $this->putAs('/api/settings/legal', ['version' => '2026-11'], $created)->assertSuccessful();

        $this->assertDatabaseCount('consent_acceptances', 0);

        $this
            ->postAs(
                '/api/consent/accept',
                [
                    'terms' => true,
                    'privacy' => true,
                ],
                $created,
            )
            ->assertSuccessful()
            ->assertJsonPath('pending', false);

        $this->assertDatabaseCount('consent_acceptances', 2);

        foreach (ConsentDocument::cases() as $document) {
            $this->assertDatabaseHas(ConsentAcceptance::class, [
                'user_id' => $created->id,
                'document' => $document->value,
                'source' => ConsentSource::UPDATE->value,
            ]);
        }

        $this->app['auth']->forgetGuards();

        $this->getAs('/api/consent/status', $created)->assertSuccessful()->assertJsonPath('pending', false);
    }

    private function createProspect(): User
    {
        return User::factory()->for(create_admin(), 'invitedBy')->createOne([
            'invitation_token' => Str::uuid()->toString(),
            'invited_at' => now(),
        ]);
    }
}

<?php

namespace Tests\Feature\Consent;

use App\Models\Setting;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class ConsentGateTest extends TestCase
{
    use ConfiguresLegalSettings;

    #[Test]
    public function blocksMutationsUntilTheCurrentConsentsAreAccepted(): void
    {
        $version = '2026-11';
        $this->configureLegalSettings(version: $version);

        $admin = create_admin();
        $this->acceptConsent($admin);

        Setting::set('legal_terms_text', 'Updated terms');

        $this
            ->putAs('/api/settings/legal', ['version' => $version], $admin)
            ->assertForbidden()
            ->assertJsonPath('code', 'consent_required')
            ->assertJsonPath('message', __('app.consent_required'));

        $this->acceptConsent($admin);

        $this->putAs('/api/settings/legal', ['version' => $version], $admin)->assertSuccessful();
    }

    #[Test]
    public function allowsMutationsWithoutAnyAcceptanceHistory(): void
    {
        $version = '2026-11';
        $this->configureLegalSettings(version: $version);

        $admin = create_admin();

        $this->putAs('/api/settings/legal', ['version' => $version], $admin)->assertSuccessful();

        $this->getAs('/api/consent/status', $admin)->assertSuccessful()->assertJsonPath('pending', false);
    }

    #[Test]
    public function allowsReadsWhilePending(): void
    {
        $this->configureLegalSettings();

        $admin = create_admin();
        $this->acceptConsent($admin);

        Setting::set('legal_terms_text', 'Updated terms');

        $this->getAs('/api/consent/status', $admin)->assertSuccessful()->assertJsonPath('pending', true);

        $this->getAs('/api/settings/legal', $admin)->assertSuccessful();
    }

    #[Test]
    public function allowsLogoutWhilePending(): void
    {
        $this->configureLegalSettings();

        $user = create_user();
        $this->acceptConsent($user);

        Setting::set('legal_terms_text', 'Updated terms');

        $this->deleteAs('/api/me', [], $user)->assertNoContent();
    }

    #[Test]
    public function textOrVersionChangesReopenTheConsentRequirement(): void
    {
        $version = '2026-11';
        $this->configureLegalSettings(version: $version);

        $user = create_user();
        $this->acceptConsent($user);

        $this->getAs('/api/consent/status', $user)->assertJsonPath('pending', false);

        Setting::set('legal_terms_text', 'Updated terms');
        $this->getAs('/api/consent/status', $user)->assertJsonPath('pending', true);
        $this->assertMutationIsBlocked($user, $version);

        $this->acceptConsent($user);

        Setting::set('legal_version', $version . '-next');
        $this->getAs('/api/consent/status', $user)->assertJsonPath('pending', true);
        $this->assertMutationIsBlocked($user, $version . '-next');
    }

    #[Test]
    public function rejectsAnAcceptanceWithoutBothConsents(): void
    {
        $this->configureLegalSettings();

        $this
            ->postAs('/api/consent/accept', ['terms' => true], create_user())
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'privacy' => __('app.consent_accept_all_required'),
            ]);

        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function doesNotBlockWhenTheLegalConfigurationIsMissing(): void
    {
        $this->putAs(
            '/api/settings/legal',
            [
                'terms_url' => '/terms',
                'privacy_url' => '/privacy',
                'version' => '2026-11',
            ],
            create_admin(),
        )->assertSuccessful();
    }

    private function acceptConsent(User $user): void
    {
        $this->postAs(
            '/api/consent/accept',
            [
                'terms' => true,
                'privacy' => true,
            ],
            $user,
        )->assertSuccessful();
    }

    private function assertMutationIsBlocked(User $user, string $version): void
    {
        $this
            ->putAs('/api/settings/legal', ['version' => $version], $user)
            ->assertForbidden()
            ->assertJsonPath('code', 'consent_required')
            ->assertJsonPath('message', __('app.consent_required'));
    }
}

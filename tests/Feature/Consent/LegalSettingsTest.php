<?php

namespace Tests\Feature\Consent;

use App\Features\Auth\Values\LegalConfiguration;
use App\Models\Setting;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class LegalSettingsTest extends TestCase
{
    use ConfiguresLegalSettings;

    #[Test]
    public function returnsAnUnconfiguredStateWhenNothingIsSet(): void
    {
        $this
            ->get('/api/consent/config')
            ->assertSuccessful()
            ->assertJsonPath('configured', false)
            ->assertJsonPath('links.terms.state', LegalConfiguration::LINK_MISSING)
            ->assertJsonPath('links.privacy.state', LegalConfiguration::LINK_MISSING);
    }

    #[Test]
    public function usesTheEnvironmentFallbackWhenSettingsAreEmpty(): void
    {
        $termsUrl = 'https://env.example/terms';
        $privacyUrl = 'https://env.example/privacy';
        $version = 'env-2026';

        config([
            'koel.legal.terms_url' => $termsUrl,
            'koel.legal.privacy_url' => $privacyUrl,
            'koel.legal.version' => $version,
        ]);

        $this
            ->get('/api/consent/config')
            ->assertSuccessful()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('links.terms.url', $termsUrl)
            ->assertJsonPath('links.privacy.url', $privacyUrl)
            ->assertJsonPath('version', $version);
    }

    #[Test]
    public function storedValuesTakePrecedenceOverTheEnvironment(): void
    {
        config([
            'koel.legal.terms_url' => 'https://env.example/terms',
            'koel.legal.privacy_url' => 'https://env.example/privacy',
        ]);

        Setting::set('legal_terms_url', '/stored-terms');
        Setting::set('legal_privacy_url', 'https://stored.example/privacy');

        $this
            ->get('/api/consent/config')
            ->assertSuccessful()
            ->assertJsonPath('links.terms.url', '/stored-terms')
            ->assertJsonPath('links.privacy.url', 'https://stored.example/privacy');
    }

    #[Test]
    public function reportsStoredInvalidLinksAsInvalid(): void
    {
        Setting::set('legal_terms_url', 'javascript:alert(1)');
        Setting::set('legal_privacy_url', '/privacy');

        $this
            ->get('/api/consent/config')
            ->assertSuccessful()
            ->assertJsonPath('configured', false)
            ->assertJsonPath('links.terms.state', LegalConfiguration::LINK_INVALID)
            ->assertJsonPath('links.privacy.state', LegalConfiguration::LINK_OK);
    }

    #[Test]
    public function persistsAllLegalSettings(): void
    {
        $payload = [
            'terms_url' => '/terms',
            'privacy_url' => 'https://example.com/privacy',
            'terms_text' => 'Terms text',
            'privacy_text' => 'Privacy text',
            'version' => '2026-11',
        ];

        $this
            ->putAs('/api/settings/legal', $payload, create_admin())
            ->assertSuccessful()
            ->assertJsonPath('settings.terms_url', $payload['terms_url'])
            ->assertJsonPath('effective.links.terms.state', LegalConfiguration::LINK_OK)
            ->assertJsonPath('configured', true);

        foreach ($payload as $field => $value) {
            self::assertSame($value, Setting::get('legal_' . $field));
        }
    }

    #[Test]
    public function rejectsInvalidLinksWithoutPersistingAnything(): void
    {
        $this
            ->putAs(
                '/api/settings/legal',
                [
                    'terms_url' => 'javascript:alert(1)',
                    'privacy_url' => '/privacy',
                    'version' => '2026-11',
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('terms_url');

        self::assertNull(Setting::get('legal_terms_url'));
        self::assertNull(Setting::get('legal_version'));
    }

    #[Test]
    public function requiresTheManageSettingsPermission(): void
    {
        $user = create_user();

        $this->putAs('/api/settings/legal', ['terms_url' => '/terms'], $user)->assertForbidden();
        $this->getAs('/api/settings/legal', $user)->assertForbidden();

        self::assertNull(Setting::get('legal_terms_url'));
    }

    #[Test]
    public function clearingASettingRestoresTheEnvironmentFallback(): void
    {
        $termsUrl = 'https://env.example/terms';

        config(['koel.legal.terms_url' => $termsUrl]);
        Setting::set('legal_terms_url', '/stored-terms');
        Setting::set('legal_privacy_url', '/privacy');

        $admin = create_admin();
        $this->acceptConsent($admin);

        $this
            ->putAs('/api/settings/legal', ['terms_url' => ''], $admin)
            ->assertSuccessful()
            ->assertJsonPath('effective.links.terms.url', $termsUrl);

        self::assertNull(Setting::get('legal_terms_url'));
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
}

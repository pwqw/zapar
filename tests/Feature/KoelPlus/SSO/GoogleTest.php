<?php

namespace Tests\Feature\KoelPlus\SSO;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Models\User;
use App\Services\Auth\SsoSessionStore;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\PlusTestCase;

use function Tests\create_user;

class GoogleTest extends PlusTestCase
{
    use ConfiguresLegalSettings;

    public function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config([
            'services.google.enabled' => true,
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
        ]);
    }

    #[Test]
    public function loginPageOmitsGoogleWhenItIsNotConfigured(): void
    {
        config(['services.google.client_id' => null]);

        self::assertSame([], collect_sso_providers());

        $this->get('/')->assertOk()->assertDontSee('auth/google', false);
    }

    #[Test]
    public function loginPageExposesGoogleWhenItIsConfigured(): void
    {
        self::assertSame(['Google'], collect_sso_providers());

        $this->get('/')->assertOk()->assertSee('"sso_providers":["Google"]', false);
    }

    #[Test]
    public function callbackWithLinkedAccountLogsInAndRestoresTheDestination(): void
    {
        create_user([
            'sso_provider' => 'Google',
            'sso_id' => '123',
            'email' => 'bruce@iron.com',
        ]);

        $this->mockGoogleUser();

        $this->withSession(['sso.redirect' => '/music/browse'])->get('auth/google/callback')->assertRedirect(
            '/music/browse',
        );

        self::assertArrayHasKey('token', session(SsoSessionStore::LOGIN_RESPONSE));

        $this->get('/')->assertOk()->assertSee('window.KOEL.auth_token', false);
    }

    #[Test]
    public function callbackWithExistingEmailLinksTheAccountWithoutDuplicatingIt(): void
    {
        $user = create_user(['email' => 'bruce@iron.com']);
        $userCount = User::query()->count();

        $this->mockGoogleUser(['getId' => 'google-456']);

        $this->get('auth/google/callback')->assertRedirect('/');

        self::assertSame($userCount, User::query()->count());
        self::assertArrayHasKey('token', session(SsoSessionStore::LOGIN_RESPONSE));

        $user->refresh();

        self::assertSame('google-456', $user->sso_id);
        self::assertSame('Google', $user->sso_provider);
    }

    #[Test]
    public function callbackWithNewAccountAsksForConsentWithoutCreatingAnAccount(): void
    {
        $this->configureLegalSettings();
        $this->mockGoogleUser();

        $this->get('auth/google/callback')->assertRedirect('auth/google/consent');

        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertSame(0, User::query()->count());

        $this
            ->get('auth/google/consent')
            ->assertOk()
            ->assertViewIs('sso-consent')
            ->assertSee('I accept the terms of service and the privacy policy')
            ->assertSee('Accept the terms of service and the privacy policy to finish creating your account.')
            ->assertSee('name="accepted"', false)
            ->assertDontSee('name="terms"', false)
            ->assertDontSee('name="privacy"', false);
    }

    #[Test]
    public function acceptingConsentCreatesTheAccountAndRecordsTheGoogleAcceptance(): void
    {
        $this->configureLegalSettings();
        $this->mockGoogleUser();

        $this->withSession(['sso.redirect' => '/music/browse'])->get('auth/google/callback')->assertRedirect(
            'auth/google/consent',
        );

        $this->post('auth/google/consent', ['accepted' => true])->assertRedirect('/music/browse');

        $user = User::query()->sole();

        self::assertSame('bruce@iron.com', $user->email);
        self::assertSame('Google', $user->sso_provider);
        self::assertSame('123', $user->sso_id);
        self::assertArrayHasKey('token', session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertNull(session(SsoSessionStore::PENDING_IDENTITY));

        $this->assertDatabaseCount('consent_acceptances', 2);
        $this->assertDatabaseHas(ConsentAcceptance::class, [
            'user_id' => $user->id,
            'document' => ConsentDocument::TERMS->value,
            'source' => ConsentSource::GOOGLE->value,
        ]);
        $this->assertDatabaseHas(ConsentAcceptance::class, [
            'user_id' => $user->id,
            'document' => ConsentDocument::PRIVACY->value,
            'source' => ConsentSource::GOOGLE->value,
        ]);
    }

    #[Test]
    public function rejectingConsentLeavesNoAccountAndNoSession(): void
    {
        $this->configureLegalSettings();
        $this->mockGoogleUser();

        $this->get('auth/google/callback')->assertRedirect('auth/google/consent');

        $this->post('auth/google/consent/cancel')->assertRedirect('/?sso_notice=consent_cancelled');

        self::assertSame(0, User::query()->count());
        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertNull(session(SsoSessionStore::PENDING_IDENTITY));
    }

    #[Test]
    public function consentWithoutTheCheckboxDoesNotCreateTheAccount(): void
    {
        $this->configureLegalSettings();
        $this->mockGoogleUser();

        $this->get('auth/google/callback');

        $this
            ->post('auth/google/consent')
            ->assertSessionHasErrors(['accepted' => __('app.consent_accept_all_required')])
            ->assertSessionDoesntHaveErrors(['terms', 'privacy']);

        self::assertSame(0, User::query()->count());
        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
    }

    #[Test]
    public function cancellingAtGoogleLeavesNoSession(): void
    {
        $this->get('auth/google/callback?error=access_denied')->assertRedirect('/?sso_notice=cancelled');

        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertSame(0, User::query()->count());
    }

    #[Test]
    public function invalidStateReturnsAHumanReadableError(): void
    {
        Socialite::expects('driver->user')->andThrow(new InvalidStateException());

        $this->get('auth/google/callback')->assertRedirect('/?sso_error=provider_error');

        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertSame(0, User::query()->count());
    }

    #[Test]
    public function callbackWithoutAVerifiedEmailIsRejected(): void
    {
        $this->mockGoogleUser(['getRaw' => ['email_verified' => false]]);

        $this->get('auth/google/callback')->assertRedirect('/?sso_error=email_unverified');

        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertSame(0, User::query()->count());
    }

    #[Test]
    public function callbackWithoutAnEmailIsRejected(): void
    {
        $this->mockGoogleUser(['getEmail' => null]);

        $this->get('auth/google/callback')->assertRedirect('/?sso_error=email_missing');

        self::assertNull(session(SsoSessionStore::LOGIN_RESPONSE));
        self::assertSame(0, User::query()->count());
    }

    #[Test]
    public function googleAvatarIsStoredOnFirstSignInAndRefreshedOnLaterOnes(): void
    {
        $user = create_user([
            'sso_provider' => 'Google',
            'sso_id' => '123',
            'email' => 'bruce@iron.com',
        ]);

        $this->mockGoogleUser(['getAvatar' => 'https://lh3.googleusercontent.com/first']);
        $this->get('auth/google/callback');
        $user->refresh();

        self::assertSame('https://lh3.googleusercontent.com/first', $user->getRawOriginal('avatar'));
        self::assertSame(User::AVATAR_SOURCE_GOOGLE, $user->avatar_source);

        $this->mockGoogleUser(['getAvatar' => 'https://lh3.googleusercontent.com/second']);
        $this->get('auth/google/callback');
        $user->refresh();

        self::assertSame('https://lh3.googleusercontent.com/second', $user->getRawOriginal('avatar'));
    }

    #[Test]
    public function googleNeverOverwritesAManualAvatar(): void
    {
        $user = create_user([
            'sso_provider' => 'Google',
            'sso_id' => '123',
            'email' => 'bruce@iron.com',
            'avatar' => 'uploaded.webp',
            'avatar_source' => User::AVATAR_SOURCE_MANUAL,
        ]);

        $this->mockGoogleUser();
        $this->get('auth/google/callback');

        $user->refresh();

        self::assertSame('uploaded.webp', $user->getRawOriginal('avatar'));
        self::assertSame(User::AVATAR_SOURCE_MANUAL, $user->avatar_source);
    }

    #[Test]
    public function googleKeepsTheCurrentAvatarWhenItHasNoPicture(): void
    {
        $user = create_user([
            'sso_provider' => 'Google',
            'sso_id' => '123',
            'email' => 'bruce@iron.com',
            'avatar' => 'https://lh3.googleusercontent.com/existing',
            'avatar_source' => User::AVATAR_SOURCE_GOOGLE,
        ]);

        $this->mockGoogleUser(['getAvatar' => null]);
        $this->get('auth/google/callback');

        $user->refresh();

        self::assertSame('https://lh3.googleusercontent.com/existing', $user->getRawOriginal('avatar'));
        self::assertSame(User::AVATAR_SOURCE_GOOGLE, $user->avatar_source);
    }

    #[Test]
    public function mobileUserAgentRunsTheSameConsentFlow(): void
    {
        $this->configureLegalSettings();
        $this->mockGoogleUser();

        $mobileUserAgent =
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 '
            . '(KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

        $this->withHeaders(['User-Agent' => $mobileUserAgent])->get('auth/google/callback')->assertRedirect(
            'auth/google/consent',
        );

        $this
            ->withHeaders(['User-Agent' => $mobileUserAgent])
            ->get('auth/google/consent')
            ->assertOk()
            ->assertViewIs('sso-consent');

        $this
            ->withHeaders(['User-Agent' => $mobileUserAgent])
            ->post('auth/google/consent', ['accepted' => true])
            ->assertRedirect('/');

        self::assertSame(1, User::query()->count());
        self::assertArrayHasKey('token', session(SsoSessionStore::LOGIN_RESPONSE));
    }

    #[Test]
    public function callbackAsksForTheTwoFactorCode(): void
    {
        create_user([
            'sso_provider' => 'Google',
            'sso_id' => '123',
            'email' => 'bruce@iron.com',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->mockGoogleUser();

        $this->withSession(['sso.redirect' => '/music/browse'])->get('auth/google/callback')->assertRedirect(
            '/music/browse',
        );

        $loginResponse = session(SsoSessionStore::LOGIN_RESPONSE);

        self::assertTrue($loginResponse['two_factor']);
        self::assertArrayHasKey('login_token', $loginResponse);

        $this->get('/')->assertOk()->assertSee('window.KOEL.two_factor_login_token', false);
    }

    private function mockGoogleUser(array $overrides = []): void
    {
        $attributes = [
            'getEmail' => 'bruce@iron.com',
            'getName' => 'Bruce Dickinson',
            'getAvatar' => 'https://lh3.googleusercontent.com/a/vatar',
            'getId' => '123',
            'getRaw' => [],
            ...$overrides,
        ];

        Socialite::expects('driver->user')->andReturn(Mockery::mock(GoogleUser::class, $attributes));
    }
}

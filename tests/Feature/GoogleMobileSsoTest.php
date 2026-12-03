<?php

namespace Tests\Feature;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\PlusTestCase;

use function Tests\create_user;

class GoogleMobileSsoTest extends PlusTestCase
{
    use ConfiguresLegalSettings;

    private const string CLIENT_ID = 'mobile-client';
    private const string KEY_ID = 'test-key';
    private const string JWKS_URI = 'https://www.googleapis.com/oauth2/v3/certs';

    private string $privateKey;

    /** @var array<string, mixed> */
    private array $jwks;

    public function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'services.google.mobile_client_id' => self::CLIENT_ID,
            'services.google.mobile_jwks_uri' => self::JWKS_URI,
        ]);

        [$this->privateKey, $this->jwks] = $this->generateKeyPair();

        Http::fake([
            self::JWKS_URI => Http::response($this->jwks),
        ]);
    }

    #[Test]
    public function knownUserLogsIn(): void
    {
        create_user([
            'sso_provider' => 'Google',
            'sso_id' => 'google-123',
            'email' => 'bruce@iron.com',
        ]);

        $this
            ->postJson('api/me/google', ['id_token' => $this->idToken(['email_verified' => 'true'])])
            ->assertOk()
            ->assertJsonStructure(['token', 'audio-token'])
            ->assertJsonMissingPath('requires_consent');
    }

    #[Test]
    public function newUserAsksForConsentWithoutCreatingAnAccount(): void
    {
        $this->configureLegalSettings();

        $this
            ->postJson('api/me/google', ['id_token' => $this->idToken()])
            ->assertOk()
            ->assertJson([
                'requires_consent' => true,
                'sso_user' => [
                    'provider' => 'Google',
                    'id' => 'google-123',
                    'email' => 'bruce@iron.com',
                    'name' => 'Bruce Dickinson',
                    'avatar' => 'https://lh3.googleusercontent.com/a/vatar',
                ],
                'legal_urls' => [
                    'terms_url' => '/terms',
                    'privacy_url' => '/privacy',
                ],
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function consentCreatesTheAccountAndRecordsBothGoogleAcceptances(): void
    {
        $this->configureLegalSettings();

        $this
            ->postJson('api/me/google/consent', [
                'id_token' => $this->idToken(),
                'terms' => true,
                'privacy' => true,
            ])
            ->assertOk()
            ->assertJsonStructure(['token', 'audio-token']);

        $user = User::query()->sole();

        self::assertSame('bruce@iron.com', $user->email);
        self::assertSame('Google', $user->sso_provider);
        self::assertSame('google-123', $user->sso_id);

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
    public function unverifiedEmailIsRejected(): void
    {
        $this
            ->postJson('api/me/google', ['id_token' => $this->idToken(['email_verified' => false])])
            ->assertUnauthorized()
            ->assertJson(['code' => 'email_unverified']);
    }

    #[Test]
    public function invalidSignatureIsRejected(): void
    {
        $this
            ->postJson('api/me/google', ['id_token' => $this->idTokenSignedByAnotherKey()])
            ->assertUnauthorized()
            ->assertJson(['code' => 'invalid_token']);
    }

    #[Test]
    public function wrongAudienceIsRejected(): void
    {
        $this
            ->postJson('api/me/google', ['id_token' => $this->idToken(['aud' => 'another-client'])])
            ->assertUnauthorized()
            ->assertJson(['code' => 'invalid_token']);
    }

    #[Test]
    public function expiredTokenIsRejected(): void
    {
        $idToken = $this->idToken(['exp' => now()->subHour()->getTimestamp()]);

        $this
            ->postJson('api/me/google', ['id_token' => $idToken])
            ->assertUnauthorized()
            ->assertJson(['code' => 'invalid_token']);
    }

    #[Test]
    public function missingSubjectIsRejected(): void
    {
        $this
            ->postJson('api/me/google', ['id_token' => $this->idToken(['sub' => null])])
            ->assertUnauthorized()
            ->assertJson(['code' => 'invalid_token']);
    }

    #[Test]
    public function googleNeverOverwritesAManualAvatar(): void
    {
        $user = create_user([
            'sso_provider' => 'Google',
            'sso_id' => 'google-123',
            'email' => 'bruce@iron.com',
            'avatar' => 'uploaded.webp',
            'avatar_source' => User::AVATAR_SOURCE_MANUAL,
        ]);

        $this->postJson('api/me/google', ['id_token' => $this->idToken()])->assertOk();

        $user->refresh();

        self::assertSame('uploaded.webp', $user->getRawOriginal('avatar'));
        self::assertSame(User::AVATAR_SOURCE_MANUAL, $user->avatar_source);
    }

    #[Test]
    public function twoFactorAccountGetsAChallengeInsteadOfTokens(): void
    {
        create_user([
            'sso_provider' => 'Google',
            'sso_id' => 'google-123',
            'email' => 'bruce@iron.com',
            'two_factor_confirmed_at' => now(),
        ]);

        $this
            ->postJson('api/me/google', ['id_token' => $this->idToken()])
            ->assertOk()
            ->assertJson(['two_factor' => true])
            ->assertJsonStructure(['login_token'])
            ->assertJsonMissingPath('token');
    }

    #[Test]
    public function consentWithoutLegalConfigurationIsUnavailable(): void
    {
        $this
            ->postJson('api/me/google/consent', [
                'id_token' => $this->idToken(),
                'terms' => true,
                'privacy' => true,
            ])
            ->assertUnprocessable()
            ->assertJson(['code' => 'consent_unavailable']);

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function loginIsThrottled(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('api/me/google', ['id_token' => 'not-a-token'])->assertUnauthorized();
        }

        $this->postJson('api/me/google', ['id_token' => 'not-a-token'])->assertTooManyRequests();
    }

    /** @param array<string, mixed> $overrides */
    private function idToken(array $overrides = []): string
    {
        return JWT::encode([...$this->claims(), ...$overrides], $this->privateKey, 'RS256', self::KEY_ID);
    }

    private function idTokenSignedByAnotherKey(): string
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        self::assertNotFalse($resource);
        self::assertTrue(openssl_pkey_export($resource, $privateKey));

        return JWT::encode($this->claims(), (string) $privateKey, 'RS256', self::KEY_ID);
    }

    /** @return array<string, mixed> */
    private function claims(): array
    {
        return [
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => 'google-123',
            'email' => 'bruce@iron.com',
            'email_verified' => true,
            'name' => 'Bruce Dickinson',
            'picture' => 'https://lh3.googleusercontent.com/a/vatar',
            'iat' => now()->getTimestamp(),
            'exp' => now()->addHour()->getTimestamp(),
        ];
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function generateKeyPair(): array
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        self::assertNotFalse($resource);
        self::assertTrue(openssl_pkey_export($resource, $privateKey));

        $details = openssl_pkey_get_details($resource);
        self::assertIsArray($details);

        return [
            (string) $privateKey,
            [
                'keys' => [[
                    'kty' => 'RSA',
                    'alg' => 'RS256',
                    'use' => 'sig',
                    'kid' => self::KEY_ID,
                    'n' => self::base64Url((string) $details['rsa']['n']),
                    'e' => self::base64Url((string) $details['rsa']['e']),
                ]],
            ],
        ];
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}

<?php

namespace Tests\Feature\WelcomeMessage;

use App\Models\Setting;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class WelcomeMessageTest extends TestCase
{
    private const string ENDPOINT = '/api/settings/welcome-message';

    #[Test]
    public function rejectsUpdatesFromUsersWithoutTheManageSettingsPermission(): void
    {
        $this->putAs(
            self::ENDPOINT,
            [
                'body' => 'Bienvenido',
                'variables' => [['name' => 'soporte', 'url' => 'https://help.example']],
            ],
            create_user(),
        )->assertForbidden();

        self::assertNull(Setting::get('welcome_message'));
        $this->assertDatabaseMissing('settings', ['key' => 'welcome_message']);
    }

    #[Test]
    public function storesTheMessageAndReturnsItFromThePublicEndpoint(): void
    {
        $body = 'Bienvenido, visita {soporte}.';
        $variables = [
            ['name' => 'soporte', 'url' => 'https://help.example/contact'],
            ['name' => 'reglas', 'url' => '/rules'],
        ];

        $this
            ->putAs(self::ENDPOINT, ['body' => $body, 'variables' => $variables], create_admin())
            ->assertSuccessful()
            ->assertJsonPath('body', $body)
            ->assertJsonPath('variables', $variables);

        $stored = Setting::get('welcome_message');

        self::assertIsArray($stored);
        self::assertSame($body, $stored['body']);
        self::assertSame($variables, $stored['variables']);

        $this->assertDatabaseHas('settings', [
            'key' => 'welcome_message',
            'organization_id' => null,
        ]);

        $this
            ->get('/api/welcome-message')
            ->assertSuccessful()
            ->assertJsonPath('body', $body)
            ->assertJsonPath('variables', $variables);
    }

    #[Test]
    public function rejectsUnsafeVariableUrlsButAcceptsHttpAndInternalPaths(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html;base64,PHNjcmlwdD4='] as $unsafeUrl) {
            $this
                ->putAs(self::ENDPOINT, ['variables' => [['name' => 'soporte', 'url' => $unsafeUrl]]], create_admin())
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['variables.0.url']);
        }

        self::assertNull(Setting::get('welcome_message'));

        $variables = [
            ['name' => 'externo', 'url' => 'https://example.com'],
            ['name' => 'interno', 'url' => '/rules'],
        ];

        $this
            ->putAs(self::ENDPOINT, ['body' => 'Ver {externo} y {interno}', 'variables' => $variables], create_admin())
            ->assertSuccessful()
            ->assertJsonPath('variables', $variables);
    }

    #[Test]
    public function rejectsInvalidAndDuplicateVariableNames(): void
    {
        $this
            ->putAs(self::ENDPOINT, ['variables' => [['name' => 'bad name!', 'url' => null]]], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variables.0.name']);

        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'variables' => [
                        ['name' => 'soporte', 'url' => null],
                        ['name' => 'soporte', 'url' => null],
                    ],
                ],
                create_admin(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variables']);

        self::assertNull(Setting::get('welcome_message'));
    }

    #[Test]
    public function stripsScriptsEventHandlersAndInlineStylesFromTheMessage(): void
    {
        $body = '<script>alert(1)</script><p onerror="alert(1)" style="color:red">Hola</p>';

        $response = $this->putAs(self::ENDPOINT, ['body' => $body], create_admin())->assertSuccessful();

        $stored = Setting::get('welcome_message');

        self::assertIsArray($stored);

        $responseBody = $response->json('body');
        $storedBody = $stored['body'] ?? null;

        foreach ([$responseBody, $storedBody] as $sanitizedBody) {
            self::assertIsString($sanitizedBody);
            self::assertStringNotContainsString('<script', $sanitizedBody);
            self::assertStringNotContainsString('onerror', $sanitizedBody);
            self::assertStringNotContainsString('style', $sanitizedBody);
            self::assertStringContainsString('<p>Hola</p>', $sanitizedBody);
        }
    }

    #[Test]
    public function clearingTheMessageRemovesTheStoredSetting(): void
    {
        Setting::set('welcome_message', ['body' => 'Hola', 'variables' => []]);

        $this
            ->putAs(self::ENDPOINT, ['body' => '   '], create_admin())
            ->assertSuccessful()
            ->assertJsonPath('body', null)
            ->assertJsonPath('variables', []);

        self::assertNull(Setting::get('welcome_message'));
        $this->assertDatabaseMissing('settings', ['key' => 'welcome_message']);
    }
}

<?php

namespace Tests\Feature\EmbeddedPages;

use App\Models\Setting;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class EmbeddedPagesTest extends TestCase
{
    private const string SETTINGS_ENDPOINT = '/api/settings/embedded-pages';

    #[Test]
    public function guestReadsAPublishedPage(): void
    {
        $page = self::page('manual');

        Setting::set('embedded_pages', [$page]);

        $this->get('/api/embedded-pages/manual')->assertOk()->assertExactJson($page);
    }

    #[Test]
    public function unknownSlugIsNotFound(): void
    {
        Setting::set('embedded_pages', [self::page('manual')]);

        $this->get('/api/embedded-pages/missing')->assertNotFound();
    }

    #[Test]
    public function anySlugIsNotFoundWhenTheListIsEmpty(): void
    {
        Setting::set('embedded_pages', []);

        $this->get('/api/embedded-pages/manual')->assertNotFound();
        $this->get('/api/embedded-pages/anything')->assertNotFound();
    }

    #[Test]
    public function updatingReplacesTheWholeList(): void
    {
        $first = self::page('manual');
        $second = self::page('guide', 'https://docs.google.com/document/d/guide/pub?embedded=true');
        $third = self::page('faq', null);

        $this->putAs(self::SETTINGS_ENDPOINT, ['pages' => [$first]], create_admin())->assertSuccessful();

        $this
            ->putAs(self::SETTINGS_ENDPOINT, ['pages' => [$second, $third]], create_admin())
            ->assertSuccessful()
            ->assertExactJson([$second, $third]);

        $this->get('/api/embedded-pages/manual')->assertNotFound();
        $this->get('/api/embedded-pages/guide')->assertOk();
    }

    #[Test]
    public function savingAnEmptyListUnpublishesEveryPage(): void
    {
        $this->putAs(self::SETTINGS_ENDPOINT, ['pages' => [self::page('manual')]], create_admin())->assertSuccessful();

        $this->putAs(self::SETTINGS_ENDPOINT, ['pages' => []], create_admin())->assertSuccessful()->assertExactJson([]);

        $this->assertDatabaseMissing('settings', ['key' => 'embedded_pages']);
        $this->get('/api/embedded-pages/manual')->assertNotFound();
    }

    #[Test]
    public function preservesTheOrderOfTheList(): void
    {
        $pages = [self::page('third'), self::page('first'), self::page('second')];

        $this
            ->putAs(self::SETTINGS_ENDPOINT, ['pages' => $pages], create_admin())
            ->assertSuccessful()
            ->assertExactJson($pages);

        $settings = $this->getAs(self::SETTINGS_ENDPOINT, create_admin())->assertOk();

        self::assertSame($pages, $settings->json());
        self::assertSame($pages, Setting::get('embedded_pages'));
    }

    #[Test]
    public function rejectsDuplicateSlugs(): void
    {
        $this
            ->putAs(self::SETTINGS_ENDPOINT, ['pages' => [self::page('manual'), self::page('manual')]], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages.1.slug']);

        $this
            ->putAs(self::SETTINGS_ENDPOINT, ['pages' => [self::page('manual'), self::page('MANUAL')]], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages.1.slug']);

        $this->assertDatabaseMissing('settings', ['key' => 'embedded_pages']);
    }

    #[Test]
    public function rejectsUrlsWithUnsupportedProtocols(): void
    {
        foreach (['javascript:alert(1)', 'data:text/html;base64,PHNjcmlwdD4=', 'ftp://example.com/doc'] as $url) {
            $this
                ->putAs(self::SETTINGS_ENDPOINT, ['pages' => [self::page('manual', $url)]], create_admin())
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['pages.0.embed_url']);
        }

        $this->assertDatabaseMissing('settings', ['key' => 'embedded_pages']);
    }

    #[Test]
    public function requiresTheManageSettingsPermission(): void
    {
        $this->putAs(self::SETTINGS_ENDPOINT, ['pages' => [self::page('manual')]], create_user())->assertForbidden();

        $this->getAs(self::SETTINGS_ENDPOINT, create_user())->assertForbidden();

        $this->assertDatabaseMissing('settings', ['key' => 'embedded_pages']);
    }

    #[Test]
    public function adminReadsTheSettings(): void
    {
        $pages = [self::page('manual'), self::page('guide')];

        Setting::set('embedded_pages', $pages);

        $this->getAs(self::SETTINGS_ENDPOINT, create_admin())->assertOk()->assertExactJson($pages);
    }

    #[Test]
    public function rejectsAPayloadWithoutPages(): void
    {
        $this
            ->putAs(self::SETTINGS_ENDPOINT, [], create_admin())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages']);

        $this->assertDatabaseMissing('settings', ['key' => 'embedded_pages']);
    }

    /** @return array{title: string, slug: string, embed_url: ?string, back_url: ?string} */
    private static function page(
        string $slug,
        ?string $embedUrl = 'https://docs.google.com/document/d/abc/pub?embedded=true',
    ): array {
        return [
            'title' => ucfirst($slug),
            'slug' => $slug,
            'embed_url' => $embedUrl,
            'back_url' => 'https://example.com/home',
        ];
    }
}

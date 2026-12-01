<?php

namespace App\Features\Seeders\Demo;

use App\Models\Setting;

final class WelcomeSeeder
{
    private const string EMBEDDED_PAGE_SLUG = 'demo';

    private const string EMBEDDED_PAGE_TITLE = 'Zapar demo';

    private const string DEMO_DOCUMENT_PATH = '/document/demo';

    private const string DEMO_DOCUMENT_EMBED_URL = 'https://example.com';

    private const string DEMO_DOCUMENT_VARIABLE = 'demo';

    public function run(): void
    {
        Setting::set('embedded_pages', [self::embeddedPage()]);
        Setting::set('welcome_message', [
            'body' => self::welcomeBody(),
            'variables' => [
                ['name' => self::DEMO_DOCUMENT_VARIABLE, 'url' => self::DEMO_DOCUMENT_PATH],
            ],
        ]);
    }

    /**
     * @return array{title: string, slug: string, embed_url: string, back_url: string}
     */
    private static function embeddedPage(): array
    {
        return [
            'title' => self::EMBEDDED_PAGE_TITLE,
            'slug' => self::EMBEDDED_PAGE_SLUG,
            'embed_url' => self::DEMO_DOCUMENT_EMBED_URL,
            'back_url' => url('/'),
        ];
    }

    private static function welcomeBody(): string
    {
        return sprintf(
            '<p>Bienvenido a Zapar. Esta demo incluye 4 artistas, 4 emisoras de radio y 4 podcasts.</p>'
            . '<p>Abrí la {%s} para ver la página de ejemplo.</p>',
            self::DEMO_DOCUMENT_VARIABLE,
        );
    }
}

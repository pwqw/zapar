<?php

namespace App\Features\EmbeddedPages\Settings;

use App\Models\Setting;
use App\Settings\Contracts\SettingGroup;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Distinct;

class EmbeddedPagesSettingGroup implements SettingGroup
{
    private const string STORAGE_KEY = 'embedded_pages';

    public function key(): string
    {
        return 'embedded-pages';
    }

    /** @inheritdoc */
    public function rules(): array
    {
        return [
            'pages' => [Rule::present(), Rule::array()],
            'pages.*.title' => [Rule::required(), Rule::string()->max(100)],
            'pages.*.slug' => [
                Rule::required(),
                Rule::string()->max(100),
                Rule::regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
                (new Distinct())->ignoreCase(),
            ],
            'pages.*.embed_url' => [Rule::nullable(), Rule::url()->protocols(['http', 'https'])],
            'pages.*.back_url' => [Rule::nullable(), Rule::url()->protocols(['http', 'https'])],
        ];
    }

    /**
     * @inheritDoc
     *
     * @return array{pages: list<array{title: string, slug: string, embed_url: ?string, back_url: ?string}>}
     */
    public function read(): array
    {
        $stored = Setting::get(self::STORAGE_KEY);

        if (!is_array($stored)) {
            return ['pages' => []];
        }

        return ['pages' => self::normalizePages($stored)];
    }

    /** @inheritdoc */
    public function write(array $payload): void
    {
        $pages = self::normalizePages($payload['pages'] ?? []);

        Setting::set(self::STORAGE_KEY, $pages ?: null);
    }

    /**
     * @param array<mixed> $pages
     *
     * @return list<array{title: string, slug: string, embed_url: ?string, back_url: ?string}>
     */
    private static function normalizePages(array $pages): array
    {
        $normalized = [];

        foreach ($pages as $page) {
            if (!is_array($page)) {
                continue;
            }

            $title = $page['title'] ?? null;
            $slug = $page['slug'] ?? null;

            if (!is_string($title) || !is_string($slug) || $title === '' || $slug === '') {
                continue;
            }

            $normalized[] = [
                'title' => $title,
                'slug' => $slug,
                'embed_url' => self::optionalString($page['embed_url'] ?? null),
                'back_url' => self::optionalString($page['back_url'] ?? null),
            ];
        }

        return $normalized;
    }

    private static function optionalString(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}

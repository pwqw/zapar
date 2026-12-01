<?php

namespace Tests\Unit\Features\EmbeddedPages\Settings;

use App\Features\EmbeddedPages\Settings\EmbeddedPagesSettingGroup;
use App\Models\Setting;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EmbeddedPagesSettingGroupTest extends TestCase
{
    #[Test]
    public function readsTheStoredPagesAsAMapThatPreservesTheirOrder(): void
    {
        $pages = [
            [
                'title' => 'Third',
                'slug' => 'third',
                'embed_url' => 'https://example.com/third',
                'back_url' => null,
            ],
            [
                'title' => 'First',
                'slug' => 'first',
                'embed_url' => null,
                'back_url' => 'https://example.com/home',
            ],
        ];

        Setting::set('embedded_pages', $pages);

        self::assertSame(['pages' => $pages], (new EmbeddedPagesSettingGroup())->read());
    }

    #[Test]
    public function readsAnEmptyPagesListWhenNothingIsStored(): void
    {
        self::assertSame(['pages' => []], (new EmbeddedPagesSettingGroup())->read());
    }
}

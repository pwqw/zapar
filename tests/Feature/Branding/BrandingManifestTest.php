<?php

namespace Tests\Feature\Branding;

use App\Models\Organization;
use App\Models\Setting;
use App\Values\Branding;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrandingManifestTest extends TestCase
{
    #[Test]
    public function manifestUsesTheCustomNameDescriptionAndThemeColorWithoutSession(): void
    {
        Setting::set(
            'branding',
            Branding::make(name: 'Little Bird', description: 'A tiny radio', accentColor: '#0f766e')->toArray(),
            Organization::default(),
        );

        $this
            ->get('manifest.json')
            ->assertOk()
            ->assertJsonPath('name', 'Little Bird')
            ->assertJsonPath('description', 'A tiny radio')
            ->assertJsonPath('theme_color', '#0f766e');
    }

    #[Test]
    public function manifestKeepsTheDefaultNameAndDescriptionWithoutBranding(): void
    {
        $this
            ->get('manifest.json')
            ->assertOk()
            ->assertJsonPath('name', config('app.name'))
            ->assertJsonPath('description', __('app.personal_audio_streaming_service'));
    }
}

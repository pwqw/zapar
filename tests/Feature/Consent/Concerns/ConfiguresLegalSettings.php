<?php

namespace Tests\Feature\Consent\Concerns;

use App\Models\Setting;

trait ConfiguresLegalSettings
{
    private function configureLegalSettings(
        ?string $termsUrl = '/terms',
        ?string $privacyUrl = '/privacy',
        ?string $version = '2026-11',
    ): void {
        Setting::set('legal_terms_url', $termsUrl);
        Setting::set('legal_privacy_url', $privacyUrl);
        Setting::set('legal_version', $version);
    }
}

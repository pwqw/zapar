<?php

namespace App\Providers;

use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Services\Radio\RadioMediaSources;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the radio playback origins into the Content-Security-Policy.
 *
 * The policy is built per HTML response, long after the boot phase, so the directive
 * is registered as a lazy source: it resolves the signed-in user's visible stations
 * only when the header is actually rendered.
 */
class RadioDirectPlaybackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (!config('koel.radio.enabled')) {
            return;
        }

        $this->app->singletonIf(CspDirectiveRegistry::class);
        $this->app->scopedIf(RadioMediaSources::class);

        $this->app->make(CspDirectiveRegistry::class)->register(
            'radio-direct-playback',
            'media-src',
            $this->mediaSources(...),
        );
    }

    /**
     * @return list<string>
     */
    private function mediaSources(): array
    {
        if (!config('koel.radio.enabled')) {
            return [];
        }

        $origins = $this->app->make(RadioMediaSources::class)->forCurrentUser();

        if (!$origins) {
            return [];
        }

        return ["'self'", 'blob:', ...$origins];
    }
}

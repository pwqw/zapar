<?php

namespace App\Providers;

use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Services\Podcast\PodcastMediaSources;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the podcast enclosure origins into the Content-Security-Policy.
 *
 * The policy is built per HTML response, long after the boot phase, so the directive
 * is registered as a lazy source: it resolves the signed-in user's subscribed
 * episodes only when the header is actually rendered.
 */
class PodcastDirectPlaybackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (!config('koel.podcasts.enabled')) {
            return;
        }

        $this->app->singletonIf(CspDirectiveRegistry::class);
        $this->app->scopedIf(PodcastMediaSources::class);

        $this->app->make(CspDirectiveRegistry::class)->register(
            'podcast-direct-playback',
            'media-src',
            $this->mediaSources(...),
        );
    }

    /**
     * @return list<string>
     */
    private function mediaSources(): array
    {
        if (!config('koel.podcasts.enabled')) {
            return [];
        }

        $origins = $this->app->make(PodcastMediaSources::class)->forCurrentUser();

        if (!$origins) {
            return [];
        }

        return ["'self'", 'blob:', ...$origins];
    }
}

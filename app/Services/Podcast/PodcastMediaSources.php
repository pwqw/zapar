<?php

namespace App\Services\Podcast;

use App\Models\User;
use App\Repositories\SongRepository;
use App\Services\Network\UrlOrigin;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Produces the exact origins a Content-Security-Policy `media-src` may allow for the
 * podcast episodes the current user is subscribed to.
 *
 * Episodes are remote enclosures, so playback needs the provider's origin. Every stored
 * URL is treated as untrusted input and structurally revalidated before it reaches the
 * policy.
 */
class PodcastMediaSources
{
    private const int CACHE_TTL_IN_MINUTES = 10;

    private const string CACHE_VERSION_KEY = 'podcast-media-sources:version';

    private const int MIN_ORIGINS_LIMIT = 8;

    /** @var array<string, list<string>> */
    private array $memo = [];

    public function __construct(
        private readonly Guard $auth,
        private readonly SongRepository $songs,
        #[Config('csp.media_src_max_origins')]
        private readonly int|string|null $mediaSrcMaxOrigins = 30,
    ) {}

    /**
     * @return list<string>
     */
    public function forCurrentUser(): array
    {
        $user = $this->auth->user();

        return $this->forUser($user instanceof User ? $user : null);
    }

    /**
     * @return list<string>
     */
    public function forUser(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $memoKey = (string) $user->id;

        if (array_key_exists($memoKey, $this->memo)) {
            return $this->memo[$memoKey];
        }

        $limit = $this->originsLimit();
        $version = (string) Cache::get(self::CACHE_VERSION_KEY, '0');
        $cacheKey = sprintf('podcast-media-sources:%s:%s:%d', $version, $memoKey, $limit);

        /** @var list<string> $origins */
        $origins = Cache::remember(
            $cacheKey,
            now()->addMinutes(self::CACHE_TTL_IN_MINUTES),
            fn (): array => $this->resolveForUser($user, $limit),
        );

        return $this->memo[$memoKey] = $origins;
    }

    public function invalidate(): void
    {
        $this->memo = [];

        Cache::forever(self::CACHE_VERSION_KEY, Str::uuid()->toString());
    }

    /**
     * @return list<string>
     */
    private function resolveForUser(User $user, int $limit): array
    {
        $origins = [];

        foreach ($this->songs->lazyGetEpisodeSourceUrlsForSubscribedPodcasts($user) as $url) {
            $origin = UrlOrigin::of($url);

            if ($origin !== null) {
                $origins[$origin] = true;
            }

            if (count($origins) > $limit) {
                break;
            }
        }

        return self::limitOrigins(array_keys($origins), $limit);
    }

    /**
     * @param list<string> $origins
     *
     * @return list<string>
     */
    private static function limitOrigins(array $origins, int $limit): array
    {
        sort($origins);

        if (count($origins) <= $limit) {
            return $origins;
        }

        Log::warning('Podcast media-src origins exceed the configured limit; truncating the list.', [
            'limit' => $limit,
            'found' => count($origins),
        ]);

        return array_slice($origins, 0, $limit);
    }

    private function originsLimit(): int
    {
        return max(self::MIN_ORIGINS_LIMIT, (int) ($this->mediaSrcMaxOrigins ?? 30));
    }
}

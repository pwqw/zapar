<?php

namespace App\Services\Radio;

use App\Models\RadioStation;
use App\Models\User;
use App\Repositories\RadioStationRepository;
use App\Services\Network\Network;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use IPLib\Factory;
use IPLib\Range\Type as RangeType;

/**
 * Produces the exact origins a Content-Security-Policy `media-src` may allow for a
 * request, based only on the radio stations that request's user can see.
 *
 * Stored origins came from a URL that was validated when the station was saved, but
 * the database is still untrusted input for a security header: every value is parsed
 * and structurally revalidated here before it reaches the policy.
 */
class RadioMediaSources
{
    private const int CACHE_TTL_IN_MINUTES = 10;

    private const string CACHE_VERSION_KEY = 'radio-media-sources:version';

    private const int MIN_ORIGINS_LIMIT = 8;

    /** @var array<string, list<string>> */
    private array $memo = [];

    public function __construct(
        private readonly Guard $auth,
        private readonly RadioStationRepository $stations,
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
        $memoKey = $user->id ?? 'guest';

        if (array_key_exists($memoKey, $this->memo)) {
            return $this->memo[$memoKey];
        }

        $limit = self::originsLimit();
        $version = (string) Cache::get(self::CACHE_VERSION_KEY, '0');
        $cacheKey = sprintf('radio-media-sources:%s:%s:%d', $version, $memoKey, $limit);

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
    private function resolveForUser(?User $user, int $limit): array
    {
        $origins = [];

        $this->stations
            ->getStreamOriginsForVisibleStations($user, $limit)
            ->each(static function (RadioStation $station) use (&$origins): void {
                foreach (self::storedOrigins($station) as $stored) {
                    $origin = self::normalizeOrigin($stored);

                    if ($origin !== null) {
                        $origins[$origin] = true;
                    }
                }
            });

        return self::limitOrigins(array_keys($origins), $limit);
    }

    /**
     * @return list<mixed>
     */
    private static function storedOrigins(RadioStation $station): array
    {
        $stored = $station->stream_origins;

        if ($stored === null) {
            $fallback = RadioStationOriginResolver::originOf($station->url);

            return $fallback === null ? [] : [$fallback];
        }

        return self::asOriginList($stored);
    }

    /**
     * @return list<mixed>
     */
    private static function asOriginList(mixed $stored): array
    {
        return match (true) {
            is_array($stored) && array_is_list($stored) => $stored,
            default => [],
        };
    }

    private static function normalizeOrigin(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $origin = RadioStationOriginResolver::originOf($value);

        if ($origin === null) {
            return null;
        }

        $uri = Uri::of($value);

        $rejected = match (true) {
            str_contains($value, '*') => true,
            $uri->user() !== null => true,
            $uri->password() !== null => true,
            $uri->path() !== '/' => true,
            $uri->query()->value() !== '' => true,
            $uri->fragment() !== null => true,
            self::isNonPublicIpLiteral($uri->host() ?? '') => true,
            default => false,
        };

        return $rejected ? null : $origin;
    }

    private static function isNonPublicIpLiteral(string $host): bool
    {
        $literal = Factory::parseAddressString(Network::unwrapIpv6Literal($host));

        return $literal !== null && $literal->getRangeType() !== RangeType::T_PUBLIC;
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

        Log::warning('Radio media-src origins exceed the configured limit; truncating the list.', [
            'limit' => $limit,
            'found' => count($origins),
        ]);

        return array_slice($origins, 0, $limit);
    }

    private static function originsLimit(): int
    {
        return max(self::MIN_ORIGINS_LIMIT, (int) config('csp.media_src_max_origins', 30));
    }
}

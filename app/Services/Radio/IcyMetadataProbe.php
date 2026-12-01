<?php

namespace App\Services\Radio;

use App\Models\RadioStation;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class IcyMetadataProbe
{
    /**
     * ICY metadata blocks are limited to 255 length units of 16 bytes each.
     */
    private const int MAX_METADATA_BLOCK_BYTES = 4080;

    /**
     * A real stream interleaves metadata every few kilobytes of audio. Anything far beyond
     * that is treated as a malformed header instead of being skipped.
     */
    private const int MAX_ICY_METAINT_BYTES = 1_048_576;

    public function __construct(
        private readonly RadioStreamConnector $connector,
        #[Config('koel.radio.metadata_timeout')]
        private readonly int $timeoutSeconds = 5,
        #[Config('koel.radio.metadata_cache_ttl')]
        private readonly int $cacheTtlSeconds = 15,
    ) {}

    /**
     * Read the current track title from the station's ICY metadata without forwarding audio.
     *
     * Returns the last cached title (or null) when another probe already holds the station
     * lock, and never propagates connection or parsing failures to the caller.
     */
    public function probe(RadioStation $station): ?string
    {
        if (Cache::has(RadioStreamMetadata::cacheKey($station))) {
            return RadioStreamMetadata::getCached($station)['stream_title'];
        }

        return $this->probeUnderLock($station) ?? RadioStreamMetadata::getCached($station)['stream_title'];
    }

    private function probeUnderLock(RadioStation $station): ?string
    {
        $title = Cache::lock(self::lockKey($station), self::lockSeconds($this->timeoutSeconds))->get(
            fn (): ?string => $this->probeStation($station),
        );

        return $title === false ? null : $title;
    }

    private function probeStation(RadioStation $station): ?string
    {
        if (Cache::has(RadioStreamMetadata::cacheKey($station))) {
            return RadioStreamMetadata::getCached($station)['stream_title'];
        }

        try {
            return $this->readTitle($station);
        } catch (Throwable $e) {
            Log::warning(sprintf('ICY probe failed for radio station %s (%s).', $station->id, $e::class));

            return $this->noMetadata($station);
        }
    }

    private function readTitle(RadioStation $station): ?string
    {
        $stream = $this->connector->connect($station->url, $this->timeoutSeconds);

        if (!is_resource($stream)) {
            Log::warning(sprintf('ICY probe could not connect to radio station %s.', $station->id));

            return $this->noMetadata($station);
        }

        try {
            stream_set_timeout($stream, $this->timeoutSeconds);

            return $this->readTitleFromStream($station, $stream);
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param resource $stream
     */
    private function readTitleFromStream(RadioStation $station, $stream): ?string
    {
        $icyMetaInt = self::extractIcyMetaInt($stream);

        $title = self::isPlausibleMetadataInterval($icyMetaInt)
            ? $this->titleAfterSkippingAudio($station, $stream, $icyMetaInt)
            : null;

        if ($title === null) {
            return $this->noMetadata($station);
        }

        RadioStreamMetadata::cache($station, $title, $this->cacheTtlSeconds);

        return $title;
    }

    /**
     * @param resource $stream
     */
    private function titleAfterSkippingAudio(RadioStation $station, $stream, int $icyMetaInt): ?string
    {
        if (self::readBytes($stream, $icyMetaInt) === null) {
            Log::warning(sprintf('ICY probe timed out while reading radio station %s.', $station->id));

            return null;
        }

        return self::readMetadataTitle($stream);
    }

    /**
     * @param resource $stream
     */
    private static function readMetadataTitle($stream): ?string
    {
        $lengthByte = self::readBytes($stream, 1);

        $blockLength = match ($lengthByte) {
            null => 0,
            default => ord($lengthByte) * 16,
        };

        $block = match ($blockLength) {
            0 => null,
            default => self::readBytes($stream, min($blockLength, self::MAX_METADATA_BLOCK_BYTES)),
        };

        return $block === null ? null : RadioStreamMetadata::parseIcyBlock($block)['stream_title'];
    }

    private static function isPlausibleMetadataInterval(int $icyMetaInt): bool
    {
        return match (true) {
            $icyMetaInt <= 0 => false,
            $icyMetaInt > self::MAX_ICY_METAINT_BYTES => false,
            default => true,
        };
    }

    /**
     * @param resource $stream
     */
    private static function extractIcyMetaInt($stream): int
    {
        $metadata = stream_get_meta_data($stream);
        $headers = is_array($metadata['wrapper_data']) ? $metadata['wrapper_data'] : [];

        $icyMetaIntHeader = Arr::first(
            $headers,
            static fn (mixed $header): bool => is_string($header) && stripos($header, 'icy-metaint:') === 0,
        );

        return $icyMetaIntHeader === null ? 0 : (int) trim(substr($icyMetaIntHeader, strlen('icy-metaint:')));
    }

    /**
     * @param resource $stream
     */
    private static function readBytes($stream, int $length): ?string
    {
        $data = stream_get_contents($stream, $length);

        return match (true) {
            $data === false => null,
            strlen($data) === $length => $data,
            default => null,
        };
    }

    private function noMetadata(RadioStation $station): null
    {
        RadioStreamMetadata::cacheNoMetadata($station, $this->cacheTtlSeconds);

        return null;
    }

    private static function lockKey(RadioStation $station): string
    {
        return "radio.icy-probe.{$station->id}";
    }

    private static function lockSeconds(int $timeoutSeconds): int
    {
        return max($timeoutSeconds * 3, 15);
    }
}

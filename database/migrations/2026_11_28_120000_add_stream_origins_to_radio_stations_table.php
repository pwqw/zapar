<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Uri;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('radio_stations', 'stream_origins')) {
            return;
        }

        Schema::table('radio_stations', static function (Blueprint $table): void {
            $table->json('stream_origins')->nullable();
        });

        DB::table('radio_stations')
            ->select(['id', 'url'])
            ->chunkById(500, static function (Collection $stations): void {
                foreach ($stations as $station) {
                    $origin = self::originOf((string) $station->url);

                    if ($origin === null) {
                        continue;
                    }

                    DB::table('radio_stations')
                        ->where('id', $station->id)
                        ->update(['stream_origins' => json_encode([$origin], JSON_THROW_ON_ERROR)]);
                }
            });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('radio_stations', 'stream_origins')) {
            return;
        }

        Schema::table('radio_stations', static function (Blueprint $table): void {
            $table->dropColumn('stream_origins');
        });
    }

    private static function originOf(string $url): ?string
    {
        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            return null;
        }

        $scheme = strtolower((string) $uri->scheme());
        $host = $uri->host();

        if (!in_array($scheme, ['http', 'https'], true) || !$host) {
            return null;
        }

        $port = $uri->port();

        return $port === null
            ? sprintf('%s://%s', $scheme, strtolower($host))
            : sprintf('%s://%s:%d', $scheme, strtolower($host), $port);
    }
};

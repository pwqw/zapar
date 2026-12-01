<?php

namespace Tests\Feature\Migrations;

use App\Models\RadioStation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BackfillStreamOriginsTest extends TestCase
{
    #[Test]
    public function backfillsADeployedStationWithTheOriginOfItsUrl(): void
    {
        self::dropStreamOriginsColumn();

        $station = RadioStation::factory()->createOne([
            'url' => 'https://Radio.Example.com:8000/live?mount=1',
        ]);

        self::runMigration();

        self::assertSame(['https://radio.example.com:8000'], self::readRawStreamOrigins($station->id));
    }

    #[Test]
    public function leavesAStationWithAnUnsupportedSchemeWithoutOrigins(): void
    {
        self::dropStreamOriginsColumn();

        $station = RadioStation::factory()->createOne(['url' => 'ftp://radio.example.com/live']);

        self::runMigration();

        self::assertNull(self::readRawStreamOrigins($station->id));
    }

    private static function dropStreamOriginsColumn(): void
    {
        Schema::table('radio_stations', static function (Blueprint $table): void {
            $table->dropColumn('stream_origins');
        });
    }

    private static function runMigration(): void
    {
        $migration = require
            database_path('migrations/2026_11_28_120000_add_stream_origins_to_radio_stations_table.php');

        $migration->up();
    }

    /**
     * @return array<mixed>|null
     */
    private static function readRawStreamOrigins(string $stationId): ?array
    {
        $raw = DB::table('radio_stations')->where('id', $stationId)->value('stream_origins');

        if ($raw === null) {
            return null;
        }

        $decoded = json_decode((string) $raw, true, flags: JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : null;
    }
}

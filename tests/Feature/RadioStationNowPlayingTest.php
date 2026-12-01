<?php

namespace Tests\Feature;

use App\Models\RadioStation;
use App\Services\Radio\IcyMetadataProbe;
use App\Services\Radio\RadioStreamMetadata;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class RadioStationNowPlayingTest extends TestCase
{
    #[Test]
    public function getNowPlaying(): void
    {
        $user = create_user();
        $station = RadioStation::factory()->createOne(['user_id' => $user->id]);

        RadioStreamMetadata::cache($station, 'Artist - Great Song');

        $this
            ->getAs("/api/radio/stations/{$station->id}/now-playing", $user)
            ->assertOk()
            ->assertJsonStructure(['stream_title', 'updated_at'])
            ->assertJsonFragment([
                'stream_title' => 'Artist - Great Song',
            ]);
    }

    #[Test]
    public function getNowPlayingWhenNoCachedData(): void
    {
        $user = create_user();
        $station = RadioStation::factory()->createOne([
            'user_id' => $user->id,
            'url' => 'http://127.0.0.1:1/stream',
        ]);

        $this
            ->getAs("/api/radio/stations/{$station->id}/now-playing", $user)
            ->assertOk()
            ->assertExactJson([
                'stream_title' => null,
                'updated_at' => null,
            ]);
    }

    #[Test]
    public function getNowPlayingWhenTheStationHasNoIcyMetadata(): void
    {
        $user = create_user();
        $station = RadioStation::factory()->createOne(['user_id' => $user->id]);

        $probe = $this->mock(IcyMetadataProbe::class);
        $probe
            ->shouldReceive('probe')
            ->once()
            ->withArgs(static fn (RadioStation $probed): bool => $probed->is($station))
            ->andReturnNull();

        $this
            ->getAs("/api/radio/stations/{$station->id}/now-playing", $user)
            ->assertOk()
            ->assertExactJson([
                'stream_title' => null,
                'updated_at' => null,
            ]);
    }

    #[Test]
    public function cannotGetNowPlayingWhenUnauthenticated(): void
    {
        $station = RadioStation::factory()->createOne();

        $this->getJson("/api/radio/stations/{$station->id}/now-playing")->assertUnauthorized();
    }

    #[Test]
    public function cannotGetNowPlayingForInaccessibleStation(): void
    {
        $user = create_user();
        $station = RadioStation::factory()->createOne(['is_public' => false]);

        $this->getAs("/api/radio/stations/{$station->id}/now-playing", $user)->assertForbidden();
    }
}

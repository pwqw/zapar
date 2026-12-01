<?php

namespace Tests\Feature\Radio;

use App\Models\RadioStation;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class RemovedRadioProxyTest extends TestCase
{
    #[Test]
    public function theRemovedRadioStreamRouteDoesNotExist(): void
    {
        $station = RadioStation::factory()->for(create_user())->createOne();

        $this->get("/radio/stream/{$station->id}")->assertNotFound();
    }

    #[Test]
    public function theRemovedStreamUrlEndpointDoesNotExist(): void
    {
        $station = RadioStation::factory()->for(create_user())->createOne();

        $this->getJson("/api/radio/stations/{$station->id}/stream-url")->assertNotFound();
    }

    #[Test]
    public function radioStationsStillExposeTheirStreamOriginsToTheClient(): void
    {
        $user = create_user();
        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => ['https://media.example.com'],
        ]);

        $this
            ->getAs('/api/radio/stations', $user)
            ->assertOk()
            ->assertJsonPath('0.stream_origins', ['https://media.example.com']);
    }
}

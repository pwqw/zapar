<?php

namespace Tests\Integration\Services;

use App\Models\RadioStation;
use App\Services\Radio\RadioMediaSources;
use App\Services\RadioService;
use App\Values\Radio\RadioStationCreateData;
use App\Values\Radio\RadioStationUpdateData;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class RadioServiceTest extends TestCase
{
    private RadioService $service;

    public function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);

        $this->service = app(RadioService::class);
    }

    #[Test]
    public function createRadioStation(): void
    {
        $user = create_user();

        $station = $this->service->createRadioStation(
            RadioStationCreateData::make(
                url: 'https://example.com/stream',
                name: 'Test Radio',
                description: 'A test radio station',
                isPublic: true,
            ),
            $user,
        );

        self::assertSame('Test Radio', $station->name);
        self::assertSame('https://example.com/stream', $station->url);
        self::assertTrue($station->is_public);
        self::assertSame('A test radio station', $station->description);
        self::assertSame($user->id, $station->user_id);
        self::assertNull($station->logo);
        self::assertSame(['https://example.com'], $station->stream_origins);
    }

    #[Test]
    public function updateRadioStation(): void
    {
        $station = RadioStation::factory()->createOne();

        $updatedStation = $this->service->updateRadioStation($station, RadioStationUpdateData::make(
            name: 'Updated Radio',
            url: 'https://example.com/new-stream',
            description: 'An updated test radio station',
        ));

        self::assertSame('Updated Radio', $updatedStation->name);
        self::assertSame('https://example.com/new-stream', $updatedStation->url);
        self::assertFalse($updatedStation->is_public);
        self::assertSame('An updated test radio station', $updatedStation->description);
        self::assertSame(['https://example.com'], $updatedStation->stream_origins);
    }

    #[Test]
    public function updateReplacesTheCachedOriginsWithTheOnesOfTheNewUrl(): void
    {
        $user = create_user();
        $mediaSources = app(RadioMediaSources::class);

        $station = $this->service->createRadioStation(
            RadioStationCreateData::make(
                url: 'https://one.example.com/stream',
                name: 'One',
                description: '',
                isPublic: true,
            ),
            $user,
        );

        self::assertSame(['https://one.example.com'], $mediaSources->forUser($user));

        $this->service->updateRadioStation($station, RadioStationUpdateData::make(
            name: 'Moved',
            url: 'https://two.example.com/stream',
            description: '',
        ));

        self::assertSame(['https://two.example.com'], $mediaSources->forUser($user));
    }

    #[Test]
    public function deleteDropsTheDeletedStationsOriginsFromTheCache(): void
    {
        $user = create_user();
        $mediaSources = app(RadioMediaSources::class);

        $station = $this->service->createRadioStation(
            RadioStationCreateData::make(
                url: 'https://gone.example.com/stream',
                name: 'Gone',
                description: '',
                isPublic: true,
            ),
            $user,
        );

        self::assertSame(['https://gone.example.com'], $mediaSources->forUser($user));

        $this->service->deleteRadioStation($station);

        self::assertSame([], $mediaSources->forUser($user));
    }
}

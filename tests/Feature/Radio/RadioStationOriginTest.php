<?php

namespace Tests\Feature\Radio;

use App\Models\RadioStation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class RadioStationOriginTest extends TestCase
{
    #[Test]
    public function rejectsALoopbackHostWithAnActionableMessage(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);

        $this
            ->postAs('/api/radio/stations', ['url' => 'http://127.0.0.1/stream', 'name' => 'Internal'], create_user())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => 'The url must point to a public URL.']);
    }

    #[Test]
    public function persistsTheInitialOriginAndTheRedirectTargetOfASingleHop(): void
    {
        $this->fakeStreamRedirectChain([
            'https://stream.example.com/live' => 'https://cdn.example.com/live',
        ]);

        $response = $this->postAs(
            '/api/radio/stations',
            ['url' => 'https://stream.example.com/live', 'name' => 'Redirected'],
            create_user(),
        )->assertCreated();

        self::assertSame(
            ['https://stream.example.com', 'https://cdn.example.com'],
            RadioStation::query()->findOrFail($response->json('id'))->stream_origins,
        );
    }

    #[Test]
    public function persistsEveryOriginOfAThreeHopRedirectChain(): void
    {
        $this->fakeStreamRedirectChain([
            'https://one.example.com/live' => 'https://two.example.com/live',
            'https://two.example.com/live' => 'https://three.example.com/live',
            'https://three.example.com/live' => 'https://four.example.com/live',
        ]);

        $response = $this->postAs(
            '/api/radio/stations',
            ['url' => 'https://one.example.com/live', 'name' => 'Long redirect'],
            create_user(),
        )->assertCreated();

        self::assertSame(
            [
                'https://one.example.com',
                'https://two.example.com',
                'https://three.example.com',
                'https://four.example.com',
            ],
            RadioStation::query()->findOrFail($response->json('id'))->stream_origins,
        );
    }

    #[Test]
    public function acceptsRedirectHopsWithoutAnAudioContentType(): void
    {
        Http::fake([
            'https://shoutcast.example.com/live' => Http::response('', 302, [
                'Location' => 'https://edge.example.com/live',
            ]),
            'https://edge.example.com/live' => Http::sequence()->push('', 500)->push('', 200, [
                'Content-Type' => 'audio/aacp',
            ]),
        ]);

        $response = $this->postAs(
            '/api/radio/stations',
            ['url' => 'https://shoutcast.example.com/live', 'name' => 'Shoutcast'],
            create_user(),
        )->assertCreated();

        self::assertSame(
            ['https://shoutcast.example.com', 'https://edge.example.com'],
            RadioStation::query()->findOrFail($response->json('id'))->stream_origins,
        );
    }

    #[Test]
    public function rejectsARedirectIntoAPrivateRange(): void
    {
        Http::fake([
            'https://stream.example.com/live' => Http::response('', 302, [
                'Location' => 'http://192.168.1.10/live',
            ]),
            'http://192.168.1.10/live' => Http::response('', 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        $this
            ->postAs(
                '/api/radio/stations',
                ['url' => 'https://stream.example.com/live', 'name' => 'Private redirect'],
                create_user(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => 'The url must point to a public URL.']);
    }

    #[Test]
    public function rejectsAChainThatExceedsTheRedirectLimit(): void
    {
        $this->fakeStreamRedirectChain([
            'https://r0.example.com/live' => 'https://r1.example.com/live',
            'https://r1.example.com/live' => 'https://r2.example.com/live',
            'https://r2.example.com/live' => 'https://r3.example.com/live',
            'https://r3.example.com/live' => 'https://r4.example.com/live',
        ]);

        $this
            ->postAs(
                '/api/radio/stations',
                ['url' => 'https://r0.example.com/live', 'name' => 'Too many redirects'],
                create_user(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('url');
    }

    #[Test]
    public function rejectsAnUnreachableStream(): void
    {
        Http::fake(static function (): void {
            throw new ConnectionException('Connection timed out');
        });

        $this
            ->postAs(
                '/api/radio/stations',
                ['url' => 'https://offline.example.com/live', 'name' => 'Offline'],
                create_user(),
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['url' => "The url couldn't be reached."]);
    }

    #[Test]
    public function acceptsPublicPlainHttpStationCreatedOverHttps(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);

        $response = $this->postAs(
            'https://localhost/api/radio/stations',
            ['url' => 'http://insecure.example.com/live', 'name' => 'Public HTTP'],
            create_user(),
        )->assertCreated();

        $station = RadioStation::query()->findOrFail($response->json('id'));

        self::assertSame('http://insecure.example.com/live', $station->url);
        self::assertSame(['http://insecure.example.com'], $station->stream_origins);
    }

    #[Test]
    public function acceptsPlainHttpWhenThePageIsNotServedOverHttps(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);

        $this->postAs(
            'http://localhost/api/radio/stations',
            ['url' => 'http://insecure.example.com/live', 'name' => 'Local stream'],
            create_user(),
        )->assertCreated();
    }

    #[Test]
    public function recalculatesAndReplacesTheOriginsWhenTheUrlChanges(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);

        $station = RadioStation::factory()->createOne([
            'url' => 'https://old.example.com/live',
            'stream_origins' => ['https://old.example.com'],
        ]);

        $this->putAs(
            "/api/radio/stations/{$station->id}",
            ['url' => 'https://new.example.com/live', 'name' => 'Moved'],
            $station->user,
        )->assertOk();

        self::assertSame(['https://new.example.com'], $station->refresh()->stream_origins);
    }

    #[Test]
    public function fillsInTheOriginsOfAnExistingStationThatHasNone(): void
    {
        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);

        $station = RadioStation::factory()->createOne([
            'url' => 'https://legacy.example.com/live',
            'stream_origins' => null,
        ]);

        $this->putAs(
            "/api/radio/stations/{$station->id}",
            ['url' => 'https://legacy.example.com/live', 'name' => 'Legacy'],
            $station->user,
        )->assertOk();

        self::assertSame(['https://legacy.example.com'], $station->refresh()->stream_origins);
    }

    /**
     * @param array<string, string> $redirects source URL => Location header
     */
    private function fakeStreamRedirectChain(array $redirects): void
    {
        $fakes = [];

        foreach ($redirects as $source => $target) {
            $fakes[$source] = Http::response('', 302, ['Location' => $target]);
        }

        $fakes['*'] = static fn () => Http::response('', 200, ['Content-Type' => 'audio/mpeg']);

        Http::fake($fakes);
    }
}

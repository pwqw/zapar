<?php

namespace Tests\Feature\Encyclopedia;

use App\Features\Encyclopedia\Models\EncyclopediaEntry;
use App\Models\Album;
use App\Models\Artist;
use App\Services\Image\ImageStorage;
use App\Values\Album\AlbumInformation;
use App\Values\Artist\ArtistInformation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Feature\Encyclopedia\Concerns\MocksEncyclopedia;
use Tests\TestCase;

use function Tests\test_path;

class LoadEncyclopediaTest extends TestCase
{
    use MocksEncyclopedia;

    #[Test]
    public function loadsAndStoresArtistInformation(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider
            ->expects('getArtistInformation')
            ->once()
            ->with(Mockery::on(static fn (Artist $candidate): bool => $candidate->is($artist)))
            ->andReturn(ArtistInformation::make(url: 'https://www.last.fm/music/artist', bio: [
                'summary' => 'Short biography',
                'full' => '<p>Full biography</p>',
            ]));

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertOk()
            ->assertJsonPath('entry.text', '<p>Full biography</p>')
            ->assertJsonPath('entry.source_url', 'https://www.last.fm/music/artist')
            ->assertJsonPath('entry.source_name', 'Last.fm')
            ->assertJsonPath('entry.provider', 'lastfm')
            ->assertJsonPath('entry.image_url', null)
            ->assertJsonPath('entry.tracks', [])
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseHas('encyclopedia_entries', [
            'entity_type' => 'artist',
            'entity_id' => $artist->id,
            'entity_name' => $artist->name,
            'provider' => 'lastfm',
            'text' => '<p>Full biography</p>',
        ]);
    }

    #[Test]
    public function keepsTheOwnDescriptionWhenTheProviderTextIsLoaded(): void
    {
        $artist = Artist::factory()->createOne(['description' => '<p>Local biography</p>']);
        $provider = $this->mockLastfm();
        $provider
            ->expects('getArtistInformation')
            ->once()
            ->andReturn(ArtistInformation::make(url: 'https://www.last.fm/music/artist', bio: [
                'summary' => 'Short biography',
                'full' => '<p>Provider biography</p>',
            ]));

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertOk()
            ->assertJsonPath('own_description', '<p>Local biography</p>')
            ->assertJsonPath('entry.text', '<p>Provider biography</p>');

        $this
            ->getAs("api/encyclopedia/artists/{$artist->id}", $artist->user)
            ->assertOk()
            ->assertJsonPath('own_description', '<p>Local biography</p>')
            ->assertJsonPath('entry.text', '<p>Provider biography</p>');

        $this->assertDatabaseHas('artists', [
            'id' => $artist->id,
            'description' => '<p>Local biography</p>',
        ]);
    }

    #[Test]
    public function loadsAlbumInformationWithItsTracks(): void
    {
        $album = Album::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider
            ->expects('getAlbumInformation')
            ->once()
            ->andReturn(AlbumInformation::make(
                url: 'https://www.last.fm/music/album',
                wiki: ['summary' => 'Wiki', 'full' => '<p>Wiki</p>'],
                tracks: [
                    ['title' => 'First Track', 'length' => 215, 'url' => 'https://www.last.fm/track/one'],
                    ['title' => 'Second Track', 'length' => null, 'url' => null],
                ],
            ));

        $this
            ->postAs("api/encyclopedia/albums/{$album->id}/load", [], $album->user)
            ->assertOk()
            ->assertJsonPath('entry.source_url', 'https://www.last.fm/music/album')
            ->assertJsonPath('entry.tracks.0.title', 'First Track')
            ->assertJsonPath('entry.tracks.0.duration', 215)
            ->assertJsonPath('entry.tracks.1.title', 'Second Track')
            ->assertJsonPath('entry.tracks.1.duration', null);
    }

    #[Test]
    public function storesTheProviderImageAlongsideTheText(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider
            ->expects('getArtistInformation')
            ->once()
            ->andReturn(ArtistInformation::make(
                url: 'https://www.last.fm/music/artist',
                image: 'https://example.com/artist.png',
                bio: ['summary' => 'Biography', 'full' => 'Biography'],
            ));

        Http::fake([
            'https://example.com/artist.png' => Http::response(File::get(test_path('fixtures/cover.png')), 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $response = $this->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)->assertOk();

        $imageFile = EncyclopediaEntry::query()->where('entity_id', $artist->id)->value('image_file');

        self::assertIsString($imageFile);
        self::assertTrue(ImageStorage::disk()->exists($imageFile));
        self::assertNotNull($response->json('entry.image_url'));
    }

    #[Test]
    public function stillLoadsTheTextWhenTheProviderImageCannotBeStored(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider
            ->expects('getArtistInformation')
            ->once()
            ->andReturn(ArtistInformation::make(
                url: 'https://www.last.fm/music/artist',
                image: 'https://example.com/artist.png',
                bio: ['summary' => 'Biography', 'full' => 'Biography'],
            ));

        Http::fake([
            'https://example.com/artist.png' => Http::response('not an image', 200, ['Content-Type' => 'text/plain']),
        ]);

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertOk()
            ->assertJsonPath('entry.text', 'Biography')
            ->assertJsonPath('entry.image_url', null);
    }

    #[Test]
    public function callsTheProviderOnlyOnceForTwoLoads(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider
            ->expects('getArtistInformation')
            ->once()
            ->andReturn(ArtistInformation::make(url: 'https://www.last.fm/music/artist', bio: [
                'summary' => 'Biography',
                'full' => 'Biography',
            ]));

        $this->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)->assertOk();
        $this->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)->assertOk();

        $this->assertDatabaseCount('encyclopedia_entries', 1);
    }

    #[Test]
    public function rejectsAnAlbumByVariousArtistsWithoutCallingTheProvider(): void
    {
        $artist = Artist::factory()->createOne(['name' => Artist::VARIOUS_NAME]);
        $album = Album::factory()->for($artist)->createOne();
        $provider = $this->mockLastfm();
        $provider->expects('getAlbumInformation')->never();

        $this
            ->postAs("api/encyclopedia/albums/{$album->id}/load", [], $album->user)
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'not_eligible');

        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }

    #[Test]
    public function rejectsTheUnknownArtistWithoutCallingTheProvider(): void
    {
        $artist = Artist::factory()->createOne(['name' => Artist::UNKNOWN_NAME]);
        $provider = $this->mockLastfm();
        $provider->expects('getArtistInformation')->never();

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'not_eligible');

        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }

    #[Test]
    public function returnsBadGatewayWhenTheProviderFails(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider->expects('getArtistInformation')->andThrow(new RuntimeException('Provider is down'));

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertStatus(502)
            ->assertJsonPath('reason', 'provider_failed');

        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }

    #[Test]
    public function returnsNoResultsWithoutStoringWhenTheProviderHasNoText(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider->expects('getArtistInformation')->andReturn(ArtistInformation::make());

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertOk()
            ->assertJsonPath('entry', null)
            ->assertJsonPath('status', 'no_results');

        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }

    #[Test]
    public function returnsNoResultsWithoutStoringWhenTheProviderReturnsNothing(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider->expects('getArtistInformation')->andReturnNull();

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertOk()
            ->assertJsonPath('entry', null)
            ->assertJsonPath('status', 'no_results');

        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }

    #[Test]
    public function rejectsLoadingWhenNoProviderIsConfigured(): void
    {
        $this->useNullEncyclopedia();
        $artist = Artist::factory()->createOne();

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'provider_not_configured');

        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }
}

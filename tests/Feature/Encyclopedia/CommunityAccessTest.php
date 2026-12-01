<?php

namespace Tests\Feature\Encyclopedia;

use App\Features\Encyclopedia\Models\EncyclopediaEntry;
use App\Models\Album;
use App\Models\Artist;
use App\Values\Artist\ArtistInformation;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Encyclopedia\Concerns\MocksEncyclopedia;
use Tests\TestCase;

use function Tests\create_user;

class CommunityAccessTest extends TestCase
{
    use MocksEncyclopedia;

    #[Test]
    public function allowsAnyAuthenticatedUserToReadAndManageAStoredEntry(): void
    {
        $artist = Artist::factory()->createOne();
        $this->createEntryFor($artist);

        $this
            ->getAs("api/encyclopedia/artists/{$artist->id}", create_user())
            ->assertOk()
            ->assertJsonPath('can_manage', true)
            ->assertJsonPath('entry.text', 'Provider text')
            ->assertJsonPath('status', 'ok');
    }

    #[Test]
    public function allowsAnUnrelatedAuthenticatedUserToLoad(): void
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

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], create_user())
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    #[Test]
    public function rejectsGuestsFromEveryRoute(): void
    {
        $artist = Artist::factory()->createOne();
        $album = Album::factory()->createOne();

        $this->getJson("api/encyclopedia/artists/{$artist->id}")->assertUnauthorized();
        $this->getJson("api/encyclopedia/albums/{$album->id}")->assertUnauthorized();
        $this->postJson("api/encyclopedia/artists/{$artist->id}/load")->assertUnauthorized();
        $this->postJson("api/encyclopedia/albums/{$album->id}/load")->assertUnauthorized();
        $this->deleteJson("api/encyclopedia/artists/{$artist->id}")->assertUnauthorized();
        $this->deleteJson("api/encyclopedia/albums/{$album->id}")->assertUnauthorized();
        $this->assertDatabaseCount('encyclopedia_entries', 0);
    }

    private function createEntryFor(Artist $artist): EncyclopediaEntry
    {
        return EncyclopediaEntry::query()->create([
            'entity_type' => 'artist',
            'entity_id' => $artist->id,
            'entity_name' => $artist->name,
            'text' => 'Provider text',
            'source_url' => 'https://example.com/source',
            'provider' => 'lastfm',
            'image_file' => null,
            'tracks' => null,
            'fetched_at' => now(),
        ]);
    }
}

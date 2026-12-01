<?php

namespace Tests\Feature\Encyclopedia;

use App\Models\Artist;
use App\Values\Artist\ArtistInformation;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Encyclopedia\Concerns\MocksEncyclopedia;
use Tests\TestCase;

class ShowEncyclopediaTest extends TestCase
{
    use MocksEncyclopedia;

    #[Test]
    public function showsTheLocalDescriptionWithoutCallingTheProvider(): void
    {
        $artist = Artist::factory()->createOne(['description' => '<p>Local biography</p>']);
        $provider = $this->mockLastfm();
        $provider->expects('getArtistInformation')->never();

        $this
            ->getAs("api/encyclopedia/artists/{$artist->id}", $artist->user)
            ->assertOk()
            ->assertJsonPath('own_description', '<p>Local biography</p>')
            ->assertJsonPath('eligible', true)
            ->assertJsonPath('provider_configured', true)
            ->assertJsonPath('can_manage', true)
            ->assertJsonPath('entry', null)
            ->assertJsonPath('status', 'ok');
    }

    #[Test]
    public function removesTheStoredEntryWhenTheArtistWasRenamed(): void
    {
        $artist = Artist::factory()->createOne(['name' => 'Original Name']);
        $provider = $this->mockLastfm();
        $provider
            ->expects('getArtistInformation')
            ->once()
            ->andReturn(ArtistInformation::make(url: 'https://www.last.fm/music/original', bio: [
                'summary' => 'Biography',
                'full' => 'Biography',
            ]));

        $this->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $artist->user)->assertOk();

        $artist->update(['name' => 'Renamed']);

        $this
            ->getAs("api/encyclopedia/artists/{$artist->id}", $artist->user)
            ->assertOk()
            ->assertJsonPath('entry', null);

        $this->assertDatabaseMissing('encyclopedia_entries', [
            'entity_type' => 'artist',
            'entity_id' => $artist->id,
        ]);
    }

    #[Test]
    public function reportsThatNoProviderIsConfigured(): void
    {
        $this->useNullEncyclopedia();
        $artist = Artist::factory()->createOne();

        $this
            ->getAs("api/encyclopedia/artists/{$artist->id}", $artist->user)
            ->assertOk()
            ->assertJsonPath('provider_configured', false)
            ->assertJsonPath('entry', null);
    }
}

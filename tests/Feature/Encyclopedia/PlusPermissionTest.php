<?php

namespace Tests\Feature\Encyclopedia;

use App\Features\Encyclopedia\Models\EncyclopediaEntry;
use App\Models\Artist;
use App\Values\Artist\ArtistInformation;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Encyclopedia\Concerns\MocksEncyclopedia;
use Tests\PlusTestCase;

use function Tests\create_admin;
use function Tests\create_manager;
use function Tests\create_user;

class PlusPermissionTest extends PlusTestCase
{
    use MocksEncyclopedia;

    #[Test]
    public function allowsTheOwnerToLoad(): void
    {
        $owner = create_user();
        $artist = Artist::factory()->createOne(['user_id' => $owner->id]);
        $provider = $this->mockLastfm();
        $provider->allows('getArtistInformation')->andReturn($this->artistInformation());

        $this
            ->postAs("api/encyclopedia/artists/{$artist->id}/load", [], $owner)
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    #[Test]
    public function allowsManagersAndAdminsToLoad(): void
    {
        $provider = $this->mockLastfm();
        $provider->allows('getArtistInformation')->andReturn($this->artistInformation());

        $managerArtist = Artist::factory()->createOne();
        $adminArtist = Artist::factory()->createOne();

        $this->postAs("api/encyclopedia/artists/{$managerArtist->id}/load", [], create_manager())->assertOk();
        $this->postAs("api/encyclopedia/artists/{$adminArtist->id}/load", [], create_admin())->assertOk();
    }

    #[Test]
    public function forbidsAnUnrelatedUserFromLoading(): void
    {
        $artist = Artist::factory()->createOne();
        $provider = $this->mockLastfm();
        $provider->expects('getArtistInformation')->never();

        $this->postAs("api/encyclopedia/artists/{$artist->id}/load", [], create_user())->assertForbidden();
    }

    #[Test]
    public function forbidsAnUnrelatedUserFromClearing(): void
    {
        $artist = Artist::factory()->createOne();
        $entry = EncyclopediaEntry::query()->create([
            'entity_type' => 'artist',
            'entity_id' => $artist->id,
            'entity_name' => $artist->name,
            'text' => 'Provider text',
            'source_url' => null,
            'provider' => 'lastfm',
            'image_file' => null,
            'tracks' => null,
            'fetched_at' => now(),
        ]);

        $this->deleteAs("api/encyclopedia/artists/{$artist->id}", [], create_user())->assertForbidden();

        $this->assertDatabaseHas('encyclopedia_entries', ['id' => $entry->id]);
    }

    private function artistInformation(): ArtistInformation
    {
        return ArtistInformation::make(url: 'https://www.last.fm/music/artist', bio: [
            'summary' => 'Biography',
            'full' => 'Biography',
        ]);
    }
}

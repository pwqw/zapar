<?php

namespace Tests\Feature\Encyclopedia;

use App\Features\Encyclopedia\Models\EncyclopediaEntry;
use App\Models\Album;
use App\Models\Artist;
use App\Services\Image\ImageStorage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ClearEncyclopediaTest extends TestCase
{
    #[Test]
    public function clearsTheAlbumEntryAndItsDerivedCoverWhileKeepingTheManualCover(): void
    {
        $album = Album::factory()->createOne(['cover' => 'manual-cover.jpg']);
        $entry = $this->createEntryFor($album, 'derived-cover.webp');

        $this->deleteAs("api/encyclopedia/albums/{$album->id}", [], $album->user)->assertNoContent();

        $this->assertDatabaseMissing('encyclopedia_entries', ['id' => $entry->id]);
        self::assertFalse(ImageStorage::disk()->exists('derived-cover.webp'));
        self::assertSame('manual-cover.jpg', $album->refresh()->cover);

        $this->deleteAs("api/encyclopedia/albums/{$album->id}", [], $album->user)->assertNoContent();
    }

    #[Test]
    public function clearsTheArtistEntryAndItsDerivedImageWhileKeepingTheManualImage(): void
    {
        $artist = Artist::factory()->createOne(['image' => 'manual-image.jpg']);
        $entry = $this->createEntryFor($artist, 'derived-image.webp');

        $this->deleteAs("api/encyclopedia/artists/{$artist->id}", [], $artist->user)->assertNoContent();

        $this->assertDatabaseMissing('encyclopedia_entries', ['id' => $entry->id]);
        self::assertFalse(ImageStorage::disk()->exists('derived-image.webp'));
        self::assertSame('manual-image.jpg', $artist->refresh()->image);

        $this->deleteAs("api/encyclopedia/artists/{$artist->id}", [], $artist->user)->assertNoContent();
    }

    private function createEntryFor(Artist|Album $entity, string $imageFile): EncyclopediaEntry
    {
        ImageStorage::disk()->put($imageFile, 'image bytes');

        return EncyclopediaEntry::query()->create([
            'entity_type' => $entity instanceof Artist ? 'artist' : 'album',
            'entity_id' => $entity->id,
            'entity_name' => $entity->name,
            'text' => 'Provider text',
            'source_url' => 'https://example.com/source',
            'provider' => 'lastfm',
            'image_file' => $imageFile,
            'tracks' => $entity instanceof Album ? [['title' => 'Track', 'duration' => 120]] : null,
            'fetched_at' => now(),
        ]);
    }
}

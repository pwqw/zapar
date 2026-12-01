<?php

namespace Tests\Unit\Seo;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Song;
use App\Seo\PublicResourceRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicResourceRegistryTest extends TestCase
{
    #[Test]
    public function findAPublicSong(): void
    {
        $song = Song::factory()->createOne(['is_public' => true]);

        $found = $this->registry()->findPublic('song', $song->id);

        self::assertNotNull($found);
        self::assertTrue($found->is($song));
    }

    #[Test]
    public function skipANonPublicSong(): void
    {
        $song = Song::factory()->createOne(['is_public' => false]);

        self::assertNull($this->registry()->findPublic('song', $song->id));
    }

    #[Test]
    public function skipAnUnknownSongId(): void
    {
        self::assertNull($this->registry()->findPublic('song', 'unknown-id'));
    }

    #[Test]
    public function findAnAlbumWithAtLeastOnePublicSong(): void
    {
        $album = Album::factory()->createOne();
        Song::factory()->for($album)->createOne(['is_public' => true]);

        $found = $this->registry()->findPublic('album', $album->id);

        self::assertNotNull($found);
        self::assertTrue($found->is($album));
    }

    #[Test]
    public function skipAnAlbumWithoutPublicSongs(): void
    {
        $album = Album::factory()->createOne();
        Song::factory()->for($album)->createOne(['is_public' => false]);

        self::assertNull($this->registry()->findPublic('album', $album->id));
    }

    #[Test]
    public function findAnArtistWithAtLeastOnePublicSong(): void
    {
        $artist = Artist::factory()->createOne();
        $album = Album::factory()->for($artist)->createOne();
        Song::factory()->for($album)->createOne(['is_public' => true]);

        $found = $this->registry()->findPublic('artist', $artist->id);

        self::assertNotNull($found);
        self::assertTrue($found->is($artist));
    }

    #[Test]
    public function skipAnArtistWithoutPublicSongs(): void
    {
        $artist = Artist::factory()->createOne();
        $album = Album::factory()->for($artist)->createOne();
        Song::factory()->for($album)->createOne(['is_public' => false]);

        self::assertNull($this->registry()->findPublic('artist', $artist->id));
    }

    #[Test]
    public function skipAnUnregisteredResourceType(): void
    {
        $song = Song::factory()->createOne(['is_public' => true]);

        self::assertNull($this->registry()->findPublic('playlist', $song->id));
    }

    private function registry(): PublicResourceRegistry
    {
        return $this->app->make(PublicResourceRegistry::class);
    }
}

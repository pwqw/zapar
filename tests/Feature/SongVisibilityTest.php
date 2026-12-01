<?php

namespace Tests\Feature;
use App\Models\Song;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SongVisibilityTest extends TestCase
{
    #[Test]
    public function verifiedUserWithoutPlusTogglesSongVisibilityInBothDirections(): void
    {
        $owner = create_user(['verified' => true]);
        $song = Song::factory()->for($owner, 'owner')->private()->createOne();

        $this->putAs('api/songs/publicize', ['songs' => [$song->id]], $owner)->assertSuccessful();
        self::assertTrue($song->refresh()->is_public);

        $this->putAs('api/songs/privatize', ['songs' => [$song->id]], $owner)->assertSuccessful();
        self::assertFalse($song->refresh()->is_public);
    }

    #[Test]
    public function unverifiedUserCannotChangeSongVisibility(): void
    {
        $owner = create_user();
        $privateSong = Song::factory()->for($owner, 'owner')->private()->createOne();
        $publicSong = Song::factory()->for($owner, 'owner')->public()->createOne();

        $this->putAs('api/songs/publicize', ['songs' => [$privateSong->id]], $owner)->assertForbidden();
        self::assertFalse($privateSong->refresh()->is_public);

        $this->putAs('api/songs/privatize', ['songs' => [$publicSong->id]], $owner)->assertForbidden();
        self::assertTrue($publicSong->refresh()->is_public);
    }}

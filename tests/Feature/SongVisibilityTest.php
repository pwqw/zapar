<?php

namespace Tests\Feature;

use App\Enums\Acl\Permission;
use App\Models\Song;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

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
    }

    #[Test]
    public function verifiedUserWithManageSongsTogglesVisibilityOfOtherUsersSongs(): void
    {
        $editor = create_user(['verified' => true]);
        $editor->givePermissionTo(Permission::MANAGE_SONGS);

        $owner = create_user();
        $externalPrivateSong = Song::factory()->for($owner, 'owner')->private()->createOne();
        $externalPublicSongs = Song::factory()->for($owner, 'owner')->public()->createMany(2);

        $this->putAs('api/songs/publicize', ['songs' => [$externalPrivateSong->id]], $editor)->assertSuccessful();
        self::assertTrue($externalPrivateSong->refresh()->is_public);

        $this->putAs(
            'api/songs/privatize',
            ['songs' => $externalPublicSongs->modelKeys()],
            $editor,
        )->assertSuccessful();

        $externalPublicSongs->each(static fn (Song $song) => self::assertFalse($song->refresh()->is_public));
    }

    #[Test]
    public function verifiedUserWithoutManageSongsCannotChangeVisibilityOfOtherUsersSongs(): void
    {
        $user = create_user(['verified' => true]);
        $owner = create_user();
        $privateSong = Song::factory()->for($owner, 'owner')->private()->createOne();
        $publicSong = Song::factory()->for($owner, 'owner')->public()->createOne();

        $this->putAs('api/songs/publicize', ['songs' => [$privateSong->id]], $user)->assertForbidden();
        self::assertFalse($privateSong->refresh()->is_public);

        $this->putAs('api/songs/privatize', ['songs' => [$publicSong->id]], $user)->assertForbidden();
        self::assertTrue($publicSong->refresh()->is_public);
    }

    #[Test]
    public function unverifiedUserWithManageSongsCannotChangeVisibility(): void
    {
        $editor = create_user();
        $editor->givePermissionTo(Permission::MANAGE_SONGS);

        $owner = create_user();
        $privateSong = Song::factory()->for($owner, 'owner')->private()->createOne();

        $this->putAs('api/songs/publicize', ['songs' => [$privateSong->id]], $editor)->assertForbidden();
        self::assertFalse($privateSong->refresh()->is_public);
    }
}

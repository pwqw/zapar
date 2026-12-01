<?php

namespace Tests\Feature\MySongs;

use App\Http\Resources\SongResource;
use App\Models\Song;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;

class ListMySongsTest extends TestCase
{
    #[Test]
    public function unauthenticatedSessionGetsUnauthorizedFromEveryEndpoint(): void
    {
        $this->getJson('api/my-songs')->assertUnauthorized();
        $this->getJson('api/my-songs/summary')->assertUnauthorized();
        $this->getJson('api/my-songs/queue')->assertUnauthorized();
    }

    #[Test]
    public function onlyOwnSongsAreReturned(): void
    {
        $user = create_user();
        $otherUser = create_user();

        $ownSongs = Song::factory()->for($user, 'owner')->createMany(2);
        Song::factory()->for($otherUser, 'owner')->createMany(3);

        $response = $this
            ->getAs('api/my-songs?cursor=', $user)
            ->assertOk()
            ->assertJsonStructure(SongResource::CURSOR_PAGINATION_JSON_STRUCTURE);

        self::assertSame(
            $ownSongs->pluck('id')->sort()->values()->all(),
            collect($response->json('data.*.id'))->sort()->values()->all(),
        );
    }

    #[Test]
    public function administratorDoesNotSeeSongsOwnedByOthers(): void
    {
        $admin = create_admin();
        $otherUser = create_user();

        Song::factory()->for($otherUser, 'owner')->createMany(2);

        $this->getAs('api/my-songs', $admin)->assertOk()->assertJsonCount(0, 'data');

        $ownSong = Song::factory()->for($admin, 'owner')->createOne();

        self::assertSame([$ownSong->id], $this->getAs('api/my-songs', $admin)->json('data.*.id'));
    }

    #[Test]
    public function publicSongsOfOtherUsersAreExcluded(): void
    {
        $user = create_user();
        $otherUser = create_user();

        $ownSong = Song::factory()->for($user, 'owner')->private()->createOne();
        Song::factory()->for($otherUser, 'owner')->public()->createOne();

        self::assertSame([$ownSong->id], $this->getAs('api/my-songs', $user)->json('data.*.id'));
    }

    #[Test]
    public function paginatesByCursorInBlocksOfFifty(): void
    {
        $user = create_user();

        Song::factory()->for($user, 'owner')->createMany(51);

        $firstPage = $this
            ->getAs('api/my-songs?cursor=', $user)
            ->assertOk()
            ->assertJsonStructure(SongResource::CURSOR_PAGINATION_JSON_STRUCTURE);

        self::assertCount(50, $firstPage->json('data'));
        self::assertSame(50, $firstPage->json('meta.per_page'));
        self::assertNotNull($firstPage->json('meta.next_cursor'));

        $secondPage = $this
            ->getAs('api/my-songs?cursor=' . $firstPage->json('meta.next_cursor'), $user)
            ->assertOk()
            ->assertJsonStructure(SongResource::CURSOR_PAGINATION_JSON_STRUCTURE);

        self::assertCount(1, $secondPage->json('data'));
        self::assertNull($secondPage->json('meta.next_cursor'));
    }

    #[Test]
    public function summaryCountsEveryOwnSongAndTheirCombinedLength(): void
    {
        $user = create_user();
        $otherUser = create_user();

        Song::factory()->for($user, 'owner')->state(['length' => 60])->createMany(51);
        Song::factory()->for($otherUser, 'owner')->createOne(['length' => 9_999]);

        $this
            ->getAs('api/my-songs/summary', $user)
            ->assertOk()
            ->assertJson([
                'song_count' => 51,
                'song_length' => 3_060,
            ]);
    }

    #[Test]
    public function summaryIsZeroForAUserWithoutSongs(): void
    {
        $this
            ->getAs('api/my-songs/summary', create_user())
            ->assertOk()
            ->assertJson([
                'song_count' => 0,
                'song_length' => 0,
            ]);
    }
}

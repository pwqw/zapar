<?php

namespace Tests\Feature\MySongs;

use App\Models\Song;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class MySongsQueueTest extends TestCase
{
    #[Test]
    public function sortedQueueContainsOnlyOwnSongsInTheRequestedOrder(): void
    {
        $user = create_user();
        $otherUser = create_user();

        $alpha = Song::factory()->for($user, 'owner')->createOne(['title' => 'Alpha']);
        $beta = Song::factory()->for($user, 'owner')->createOne(['title' => 'Beta']);
        $gamma = Song::factory()->for($user, 'owner')->createOne(['title' => 'Gamma']);

        Song::factory()->for($otherUser, 'owner')->createMany(2);

        self::assertSame(
            [$alpha->id, $beta->id, $gamma->id],
            $this->getAs('api/my-songs/queue?sort=title&order=asc', $user)->assertOk()->json('*.id'),
        );

        self::assertSame(
            [$gamma->id, $beta->id, $alpha->id],
            $this->getAs('api/my-songs/queue?sort=title&order=desc', $user)->assertOk()->json('*.id'),
        );
    }

    #[Test]
    public function randomQueueContainsOnlyOwnSongs(): void
    {
        $user = create_user();
        $otherUser = create_user();

        $ownSongs = Song::factory()->for($user, 'owner')->createMany(3);
        Song::factory()->for($otherUser, 'owner')->createMany(2);

        $receivedIds = $this->getAs('api/my-songs/queue?order=rand', $user)->assertOk()->json('*.id');

        self::assertCount(3, $receivedIds);
        self::assertSame(
            $ownSongs->pluck('id')->sort()->values()->all(),
            collect($receivedIds)->sort()->values()->all(),
        );
    }

    #[Test]
    public function queueLimitIsValidatedBetweenOneAndFiveHundred(): void
    {
        $user = create_user();

        Song::factory()->for($user, 'owner')->createMany(5);

        self::assertCount(
            2,
            $this->getAs('api/my-songs/queue?order=asc&sort=title&limit=2', $user)->assertOk()->json('*'),
        );

        $this
            ->getAs('api/my-songs/queue?order=asc&sort=title&limit=999', $user)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');
    }

    #[Test]
    public function sortIsRequiredUnlessOrderIsRandom(): void
    {
        $this
            ->getAs('api/my-songs/queue?order=asc', create_user())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    }

    #[Test]
    public function queueCanBeSortedByFavoriteStatus(): void
    {
        $user = create_user();
        $otherUser = create_user();

        $alpha = Song::factory()->for($user, 'owner')->createOne(['title' => 'Alpha']);
        $beta = Song::factory()->for($user, 'owner')->createOne(['title' => 'Beta']);
        $gamma = Song::factory()->for($user, 'owner')->createOne(['title' => 'Gamma']);

        $alpha->favorites()->create(['user_id' => $user->id]);
        $gamma->favorites()->create(['user_id' => $user->id]);

        $someoneElsesSong = Song::factory()->for($otherUser, 'owner')->createOne(['title' => 'Delta']);

        $descendingIds = $this->getAs('api/my-songs/queue?sort=favorite&order=desc', $user)->assertOk()->json('*.id');

        self::assertCount(3, $descendingIds);
        self::assertEqualsCanonicalizing([$alpha->id, $gamma->id], array_slice($descendingIds, 0, 2));
        self::assertSame($beta->id, $descendingIds[2]);

        $ascendingIds = $this->getAs('api/my-songs/queue?sort=favorite&order=asc', $user)->assertOk()->json('*.id');

        self::assertSame($beta->id, $ascendingIds[0]);
        self::assertEqualsCanonicalizing([$alpha->id, $gamma->id], array_slice($ascendingIds, 1));

        self::assertNotContains($someoneElsesSong->id, $descendingIds);
    }

    #[Test]
    public function unknownSortColumnIsRejected(): void
    {
        $this
            ->getAs('api/my-songs/queue?sort=bogus', create_user())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort');
    }
}

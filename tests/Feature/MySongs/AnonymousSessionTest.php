<?php

namespace Tests\Feature\MySongs;

use App\Models\Song;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\TestCase;

use function Tests\create_user;

class AnonymousSessionTest extends TestCase
{
    use ConfiguresLegalSettings;

    public function setUp(): void
    {
        parent::setUp();

        config(['koel.misc.allow_anonymous' => true]);
        $this->configureLegalSettings();
    }

    #[Test]
    public function anonymousSessionSeesNoSongsAndAZeroedSummary(): void
    {
        $owner = create_user();

        Song::factory()->for($owner, 'owner')->public()->createOne();
        Song::factory()->for($owner, 'owner')->private()->createOne();

        $this->withToken($this->startAnonymousSession());

        $this->getJson('api/my-songs?cursor=')->assertOk()->assertJsonCount(0, 'data');
        $this
            ->getJson('api/my-songs/summary')
            ->assertOk()
            ->assertJson([
                'song_count' => 0,
                'song_length' => 0,
            ]);
    }

    private function startAnonymousSession(): string
    {
        return $this
            ->postJson('api/me/anonymous', [
                'terms' => true,
                'privacy' => true,
            ])
            ->assertOk()
            ->json('token');
    }
}

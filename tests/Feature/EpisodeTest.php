<?php

namespace Tests\Feature;

use App\Http\Resources\SongResource;
use App\Models\Song;
use App\Services\Auth\TokenManager;
use App\Values\CompositeToken;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class EpisodeTest extends TestCase
{
    #[Test]
    public function fetchEpisode(): void
    {
        $episode = Song::factory()->asEpisode()->createOne();

        $this->getAs("api/songs/{$episode->id}")->assertJsonStructure(SongResource::JSON_STRUCTURE);
    }

    #[Test]
    public function exposesTheProviderEnclosureAndItsOrigin(): void
    {
        $episode = Song::factory()->asEpisode()->createOne(['path' => 'https://cdn.example.com/episodes/42.mp3']);

        $this
            ->getAs("api/songs/{$episode->id}")
            ->assertJsonPath('episode_source_url', 'https://cdn.example.com/episodes/42.mp3')
            ->assertJsonPath('episode_source_origins', ['https://cdn.example.com']);
    }

    #[Test]
    public function doesNotExposeASourceForRegularSongs(): void
    {
        $song = Song::factory()->createOne();

        $this
            ->getAs("api/songs/{$song->id}")
            ->assertJsonMissingPath('episode_source_url')
            ->assertJsonMissingPath('episode_source_origins');
    }

    #[Test]
    public function redirectsEpisodePlaybackToTheProviderWithoutRelayingAudio(): void
    {
        $user = create_user();
        $episode = Song::factory()->asEpisode()->createOne(['path' => 'https://cdn.example.com/episodes/42.mp3']);

        /** @var CompositeToken $token */
        $token = app(TokenManager::class)->createCompositeToken($user);

        $this->get("play/{$episode->id}?t=$token->audioToken")->assertRedirect(
            'https://cdn.example.com/episodes/42.mp3',
        );
    }
}

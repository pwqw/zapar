<?php

namespace Tests\Feature\Podcast;

use App\Models\Podcast;
use App\Models\Song;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class PodcastMediaSourcesCspTest extends TestCase
{
    #[Test]
    public function allowsTheOriginsOfTheEpisodesTheUserIsSubscribedTo(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user();
        $podcast = Podcast::factory()->createOne();
        $user->podcasts()->attach($podcast);

        Song::factory()
            ->asEpisode()
            ->createOne([
                'podcast_id' => $podcast->id,
                'path' => 'https://cdn.example.com/episodes/42.mp3',
            ]);

        $mediaSources = $this->mediaSourcesFor($user);

        self::assertContains("'self'", $mediaSources);
        self::assertContains('blob:', $mediaSources);
        self::assertContains('https://cdn.example.com', $mediaSources);
        self::assertNotContains('*', $mediaSources);
        self::assertNotContains('https:', $mediaSources);
        self::assertNotContains('http:', $mediaSources);
    }

    #[Test]
    public function leavesOutTheOriginsOfPodcastsTheUserIsNotSubscribedTo(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user();
        $podcast = Podcast::factory()->createOne();

        Song::factory()
            ->asEpisode()
            ->createOne([
                'podcast_id' => $podcast->id,
                'path' => 'https://foreign.example.com/episodes/42.mp3',
            ]);

        $header = $this->headerFor($user);

        self::assertStringNotContainsString('foreign.example.com', (string) $header);
    }

    /**
     * @return list<string>
     */
    private function mediaSourcesFor(User $user): array
    {
        $header = $this->headerFor($user);
        self::assertNotNull($header);

        self::assertSame(1, preg_match('/media-src ([^;]+)/', $header, $matches));

        $sources = explode(' ', $matches[1]);

        foreach ($sources as $source) {
            self::assertNotSame('*', $source);
        }

        return $sources;
    }

    private function headerFor(User $user): ?string
    {
        $response = $this->withToken($user->createToken('koel')->plainTextToken)->withoutVite()->get('/');
        $response->assertOk();

        return $response->headers->get('Content-Security-Policy-Report-Only');
    }
}

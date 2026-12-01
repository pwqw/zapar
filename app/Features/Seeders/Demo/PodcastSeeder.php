<?php

namespace App\Features\Seeders\Demo;

use App\Models\Podcast;
use App\Models\Song;
use App\Models\User;
use App\Services\Podcast\PodcastService;
use Illuminate\Console\OutputStyle;
use Illuminate\Console\View\Components\Factory;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Throwable;

final class PodcastSeeder
{
    private const float EPISODE_LENGTH_SECONDS = 10.083_125;

    private const string EPISODE_MIME_TYPE = 'audio/mpeg';

    private const string EPISODE_AUDIO_URL = 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3';

    public function __construct(
        private readonly PodcastService $podcastService,
    ) {}

    public function run(): void
    {
        foreach (DemoAccounts::artists() as $artist) {
            $user = $this->artistUser($artist['email']);

            if (!$user) {
                $this->warn(sprintf('Artist account %s not found. Skipping %s.', $artist['email'], $artist['name']));

                continue;
            }

            try {
                $this->seedPodcast($user, $artist['podcast']);
            } catch (Throwable $e) {
                $this->warn(sprintf('Could not seed podcast %s: %s', $artist['podcast']['title'], $e->getMessage()));
            }
        }
    }

    /**
     * @param array{
     *     title: string,
     *     description: string,
     *     url: string,
     *     episodes: list<array{title: string, slug: string}>
     * } $podcastData
     */
    private function seedPodcast(User $user, array $podcastData): void
    {
        $podcast = Podcast::query()->firstOrCreate(['url' => $podcastData['url']], [
            'title' => $podcastData['title'],
            'description' => $podcastData['description'],
            'link' => sprintf('https://zapar.test/podcasts/%s', Str::slug($podcastData['title'])),
            'image' => sprintf('https://placehold.co/600x600/png?text=%s', rawurlencode($podcastData['title'])),
            'author' => $user->name,
            'categories' => [],
            'explicit' => false,
            'language' => 'en',
            'metadata' => [],
            'added_by' => $user->id,
            'last_synced_at' => now(),
        ]);

        $this->episodes($podcast, $podcastData['episodes']);

        if (!$user->subscribedToPodcast($podcast)) {
            $this->podcastService->subscribeUserToPodcast($user, $podcast);
        }
    }

    /**
     * @param list<array{title: string, slug: string}> $episodes
     */
    private function episodes(Podcast $podcast, array $episodes): void
    {
        foreach ($episodes as $episode) {
            $guid = sprintf('demo-%s@zapar.test', $episode['slug']);

            Song::query()->firstOrCreate([
                'podcast_id' => $podcast->id,
                'episode_guid' => $guid,
            ], [
                'title' => $episode['title'],
                'length' => self::EPISODE_LENGTH_SECONDS,
                'lyrics' => '',
                'path' => self::EPISODE_AUDIO_URL,
                'mtime' => time(),
                'mime_type' => self::EPISODE_MIME_TYPE,
                'episode_metadata' => [
                    'link' => $podcast->link,
                    'description' => sprintf('%s, an episode of %s.', $episode['title'], $podcast->title),
                    'duration' => self::EPISODE_LENGTH_SECONDS,
                    'image' => $podcast->image,
                ],
                'is_public' => true,
                'owner_id' => null,
                'artist_id' => null,
                'album_id' => null,
                'storage' => null,
                'track' => null,
                'disc' => 0,
                'year' => null,
            ]);
        }
    }

    private function artistUser(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    private function warn(string $message): void
    {
        $components = new Factory(new OutputStyle(new ArrayInput([]), new ConsoleOutput()));

        $components->warn($message);
    }
}

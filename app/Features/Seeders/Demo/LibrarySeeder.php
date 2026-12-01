<?php

namespace App\Features\Seeders\Demo;

use App\Enums\SongStorageType;
use App\Features\Seeders\Services\DemoMediaInstaller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\RadioStation;
use App\Models\Song;
use App\Models\User;
use App\Services\Radio\RadioMediaSources;
use App\Services\Radio\RadioStationOriginResolver;
use App\Services\Radio\RadioStreamConnector;
use App\Services\RadioService;
use App\Values\Radio\RadioStationCreateData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

final class LibrarySeeder
{
    private const float AUDIO_LENGTH_SECONDS = 10.083_125;

    private const string AUDIO_MIME_TYPE = 'audio/mpeg';

    public function __construct(
        private readonly DemoMediaInstaller $mediaInstaller,
        private readonly RadioService $radioService,
        private readonly RadioMediaSources $radioMediaSources,
        private readonly RadioStreamConnector $streamConnector,
    ) {}

    public function run(Command $command): void
    {
        foreach (DemoAccounts::artists() as $artist) {
            $user = $this->artistUser($artist['email']);

            if (!$user) {
                $command->warn(sprintf('Artist account %s not found. Skipping %s.', $artist['email'], $artist['name']));

                continue;
            }

            $this->seedArtist($user, $artist, $command);
        }
    }

    /**
     * @param array{
     *     name: string,
     *     email: string,
     *     album: array{
     *         name: string,
     *         genre: ?string,
     *         songs: list<array{title: string, slug: string}>
     *     },
     *     radio: array{name: string, url: string},
     *     podcast: array{
     *         title: string,
     *         description: string,
     *         url: string,
     *         episodes: list<array{title: string, slug: string}>
     *     }
     * } $artist
     */
    private function seedArtist(User $user, array $artist, Command $command): void
    {
        $profile = $this->artistProfile($user, $artist['name']);
        $album = $this->album($user, $profile, $artist['album']);

        foreach ($artist['album']['songs'] as $index => $song) {
            $this->song($user, $album, $song, $index + 1, $artist['album']['genre']);
        }

        $this->radioStation($user, $artist['radio'], $artist['name'], $command);
    }

    private function artistProfile(User $user, string $name): Artist
    {
        return Artist::query()->firstOrCreate([
            'user_id' => $user->id,
            'name' => $name,
        ]);
    }

    /**
     * @param array{
     *     name: string,
     *     genre: ?string,
     *     songs: list<array{title: string, slug: string}>
     * } $albumData
     */
    private function album(User $user, Artist $artist, array $albumData): Album
    {
        return Album::query()->firstOrCreate([
            'user_id' => $user->id,
            'artist_id' => $artist->id,
            'name' => $albumData['name'],
        ], [
            'artist_name' => $artist->name,
            'cover' => '',
            'year' => DemoAccounts::ALBUM_YEAR,
        ]);
    }

    /**
     * @param array{title: string, slug: string} $songData
     */
    private function song(User $user, Album $album, array $songData, int $track, ?string $genre): void
    {
        $path = $this->mediaPath(DemoAccounts::songPath($songData['slug']));

        $song = Song::query()->firstOrCreate([
            'owner_id' => $user->id,
            'path' => $path,
        ], [
            'album_id' => $album->id,
            'album_name' => $album->name,
            'artist_id' => $album->artist_id,
            'artist_name' => $album->artist_name,
            'title' => $songData['title'],
            'length' => self::AUDIO_LENGTH_SECONDS,
            'track' => $track,
            'disc' => 1,
            'year' => DemoAccounts::ALBUM_YEAR,
            'lyrics' => '',
            'mtime' => $this->mediaTimestamp($path),
            'mime_type' => self::AUDIO_MIME_TYPE,
            'file_size' => $this->mediaSize($path),
            'hash' => md5($path),
            'is_public' => true,
            'storage' => SongStorageType::LOCAL,
        ]);

        if ($genre !== null) {
            $song->syncGenres($genre);
        }
    }

    /**
     * @param array{name: string, url: string} $radio
     */
    private function radioStation(User $user, array $radio, string $artistName, Command $command): void
    {
        $exists = RadioStation::query()->where('user_id', $user->id)->where('url', $radio['url'])->exists();

        if ($exists) {
            return;
        }

        $this->probeRadioStream($radio['url'], $command);

        try {
            $this->radioService->createRadioStation(
                RadioStationCreateData::make(
                    url: $radio['url'],
                    name: $radio['name'],
                    description: sprintf('Demo radio station for %s.', $artistName),
                    isPublic: true,
                ),
                $user,
            );
        } catch (Throwable $e) {
            $command->warn(sprintf(
                'Could not resolve %s; creating it without stream origins: %s',
                $radio['url'],
                $e->getMessage(),
            ));

            RadioStation::query()->create([
                'user_id' => $user->id,
                'name' => $radio['name'],
                'url' => $radio['url'],
                'description' => sprintf('Demo radio station for %s.', $artistName),
                'is_public' => true,
                'stream_origins' => $this->fallbackStreamOrigins($radio['url']),
            ]);

            $this->radioMediaSources->invalidate();
        }
    }

    private function probeRadioStream(string $url, Command $command): void
    {
        try {
            $stream = $this->streamConnector->connect($url, 3);
        } catch (Throwable $e) {
            $command->warn(sprintf('Could not probe %s: %s', $url, $e->getMessage()));

            return;
        }

        if (is_resource($stream)) {
            fclose($stream);

            return;
        }

        $command->warn(sprintf('Radio stream %s did not respond. The station will still be created.', $url));
    }

    /**
     * @return list<string>
     */
    private function fallbackStreamOrigins(string $url): array
    {
        $origin = RadioStationOriginResolver::originOf($url);

        return $origin === null ? [] : [$origin];
    }

    private function artistUser(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    private function mediaPath(string $relativePath): string
    {
        return $this->mediaInstaller->rootPath() . DIRECTORY_SEPARATOR . $relativePath;
    }

    private function mediaTimestamp(string $path): int
    {
        return File::isReadable($path) ? File::lastModified($path) : time();
    }

    private function mediaSize(string $path): ?int
    {
        return File::isReadable($path) ? File::size($path) : null;
    }
}

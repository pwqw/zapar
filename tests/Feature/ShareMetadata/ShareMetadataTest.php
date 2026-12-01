<?php

namespace Tests\Feature\ShareMetadata;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Podcast;
use App\Models\RadioStation;
use App\Models\Setting;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Support\Str;
use PhanAn\Poddle\Values\EpisodeMetadata;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShareMetadataTest extends TestCase
{
    private static ?string $originalCleanUrlsEnabled = null;

    public function createApplication(): Application
    {
        self::$originalCleanUrlsEnabled ??= $_SERVER['CLEAN_URLS_ENABLED'] ?? null;
        $_SERVER['CLEAN_URLS_ENABLED'] = 'true';

        return parent::createApplication();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$originalCleanUrlsEnabled === null) {
            unset($_SERVER['CLEAN_URLS_ENABLED']);
        } else {
            $_SERVER['CLEAN_URLS_ENABLED'] = self::$originalCleanUrlsEnabled;
        }

        parent::tearDownAfterClass();
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    #[Test]
    public function renderTheMetadataOfAPublicSong(): void
    {
        $album = Album::factory()->createOne();
        $song = Song::factory()->for($album)->public()->createOne();
        $title = sprintf('%s — %s', $song->title, $song->artist_name);

        $this
            ->get('/songs/' . $song->id)
            ->assertOk()
            ->assertSee('<title>' . e($title) . '</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/songs/' . $song->id . '">', false)
            ->assertSee('<meta property="og:title" content="' . e($title) . '">', false)
            ->assertSee('<meta property="og:url" content="http://localhost/songs/' . $song->id . '">', false)
            ->assertSee('<meta property="og:image" content="' . e(image_storage_url($album->cover)) . '">', false)
            ->assertSee('<meta property="og:type" content="music.song">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function respondNotFoundWithTheBrandMetadataForAPrivateSong(): void
    {
        $album = Album::factory()->createOne();
        $song = Song::factory()->for($album)->private()->createOne();

        $this
            ->get('/songs/' . $song->id)
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<title>' . e(config('app.name')) . '</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertDontSee($song->title, false)
            ->assertDontSee($album->cover, false)
            ->assertDontSee('og:', false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function respondNotFoundWithTheBrandMetadataForAMissingSong(): void
    {
        $this
            ->get('/songs/' . Str::uuid())
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<title>' . e(config('app.name')) . '</title>', false)
            ->assertDontSee('og:', false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function renderTheMetadataOfAPublicAlbum(): void
    {
        $album = Album::factory()->createOne();
        Song::factory()->for($album)->public()->createOne();

        $this
            ->get('/albums/' . $album->id)
            ->assertOk()
            ->assertSee('<title>' . e($album->name) . '</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/albums/' . $album->id . '">', false)
            ->assertSee('<meta property="og:title" content="' . e($album->name) . '">', false)
            ->assertSee('<meta property="og:image" content="' . e(image_storage_url($album->cover)) . '">', false)
            ->assertSee('<meta property="og:type" content="music.album">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function keepTheCanonicalOfAnAlbumWithoutItsTab(): void
    {
        $album = Album::factory()->createOne();
        Song::factory()->for($album)->public()->createOne();

        $this
            ->get('/albums/' . $album->id . '/songs')
            ->assertOk()
            ->assertSee('<title>' . e($album->name) . '</title>', false)
            ->assertSee('<link rel="canonical" href="http://localhost/albums/' . $album->id . '">', false)
            ->assertDontSee('/albums/' . $album->id . '/songs"', false);
    }

    #[Test]
    public function renderNeutralMetadataForAnAlbumTabOutsideTheAllowedList(): void
    {
        $album = Album::factory()->createOne();
        Song::factory()->for($album)->public()->createOne();

        $this
            ->get('/albums/' . $album->id . '/tracks')
            ->assertOk()
            ->assertSee('<title>' . e(config('app.name')) . '</title>', false)
            ->assertDontSee($album->name, false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function renderTheMetadataOfAPublicArtist(): void
    {
        $artist = Artist::factory()->createOne();
        $album = Album::factory()->for($artist)->createOne();
        Song::factory()->for($album)->public()->createOne();

        $this
            ->get('/artists/' . $artist->id)
            ->assertOk()
            ->assertSee('<title>' . e($artist->name) . '</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/artists/' . $artist->id . '">', false)
            ->assertSee('<meta property="og:title" content="' . e($artist->name) . '">', false)
            ->assertSee('<meta property="og:image" content="' . e(image_storage_url($artist->image)) . '">', false)
            ->assertSee('<meta property="og:type" content="music.musician">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function respondNotFoundWithoutResourceDataForAnAlbumWithoutPublicSongs(): void
    {
        $album = Album::factory()->createOne();
        Song::factory()->for($album)->private()->createOne();

        $this
            ->get('/albums/' . $album->id)
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee($album->name, false)
            ->assertDontSee($album->cover, false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function respondNotFoundWithoutResourceDataForAnArtistWithoutPublicSongs(): void
    {
        $artist = Artist::factory()->createOne();
        $album = Album::factory()->for($artist)->createOne();
        Song::factory()->for($album)->private()->createOne();

        $this
            ->get('/artists/' . $artist->id)
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee($artist->name, false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function renderTheMetadataOfAPublicEpisode(): void
    {
        $episode = Song::factory()->asEpisode()->createOne(['title' => 'First Episode']);
        $title = sprintf('%s — %s', $episode->title, $episode->podcast->title);

        $this
            ->get('/episodes/' . $episode->id)
            ->assertOk()
            ->assertSee('<title>' . e($title) . '</title>', false)
            ->assertSee('<link rel="canonical" href="http://localhost/episodes/' . $episode->id . '">', false)
            ->assertSee('<meta property="og:title" content="' . e($title) . '">', false)
            ->assertSee('<meta property="og:image" content="' . e($episode->episode_metadata->image) . '">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function keepPodcastEpisodesIndexableWhenTheyAreNotMarkedPublic(): void
    {
        $episode = Song::factory()->asEpisode()->createOne(['is_public' => false]);

        $this
            ->get('/episodes/' . $episode->id)
            ->assertOk()
            ->assertSee('<title>' . e($episode->title) . ' — ' . e($episode->podcast->title) . '</title>', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function fallBackToThePodcastImageForAnEpisodeWithoutItsOwnImage(): void
    {
        $episode = Song::factory()
            ->asEpisode()
            ->createOne([
                'episode_metadata' => EpisodeMetadata::fromArray(['description' => 'An episode without artwork.']),
            ]);
        $episode->podcast->update(['image' => 'https://cdn.example.com/podcast.jpg']);

        $this->get('/episodes/' . $episode->id)->assertOk()->assertSee(
            '<meta property="og:image" content="https://cdn.example.com/podcast.jpg">',
            false,
        );
    }

    #[Test]
    public function neverRenderSongMetadataForAnEpisodeOnTheSongPath(): void
    {
        $episode = Song::factory()->asEpisode()->createOne();

        $this
            ->get('/songs/' . $episode->id)
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee($episode->title, false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function respondNotFoundWithoutResourceDataForAPlaylist(): void
    {
        $playlist = Playlist::factory()->createOne(['name' => 'Secret Road Trip']);

        $this
            ->get('/playlists/' . $playlist->id)
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('Secret Road Trip', false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function renderTheMetadataOfAPublicPodcast(): void
    {
        $podcast = Podcast::factory()->createOne([
            'title' => 'Fresh Air',
            'description' => 'Interviews with writers and musicians.',
            'image' => 'https://cdn.example.com/fresh-air.jpg',
        ]);

        $this
            ->get('/podcasts/' . $podcast->id)
            ->assertOk()
            ->assertSee('<title>Fresh Air</title>', false)
            ->assertSee('<meta name="description" content="Interviews with writers and musicians.">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/podcasts/' . $podcast->id . '">', false)
            ->assertSee('<meta property="og:image" content="https://cdn.example.com/fresh-air.jpg">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function renderTheMetadataOfAPublicRadioStation(): void
    {
        $station = RadioStation::factory()->createOne([
            'name' => 'Jazz FM',
            'description' => 'Jazz all day long.',
            'is_public' => true,
        ]);

        $this
            ->get('/radio/stations/' . $station->id)
            ->assertOk()
            ->assertSee('<title>Jazz FM</title>', false)
            ->assertSee('<meta name="description" content="Jazz all day long.">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/radio/stations/' . $station->id . '">', false)
            ->assertSee('<meta property="og:image" content="' . e(image_storage_url($station->logo)) . '">', false)
            ->assertSee('<meta property="og:type" content="music.radio_station">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function respondNotFoundWithoutResourceDataForAPrivateRadioStation(): void
    {
        $station = RadioStation::factory()->createOne(['name' => 'Secret FM', 'is_public' => false]);

        $this
            ->get('/radio/stations/' . $station->id)
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('Secret FM', false)
            ->assertDontSee($station->logo, false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function answerTheOwnerOfAPrivateRadioStationWithoutLeakingItsMetadata(): void
    {
        $station = RadioStation::factory()->createOne(['name' => 'Secret FM', 'is_public' => false]);

        $this
            ->actingAs($station->user)
            ->get('/radio/stations/' . $station->id)
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('Secret FM', false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function respondNotFoundForMissingOrMalformedResourceIds(): void
    {
        foreach ([
            '/songs/999999',
            '/songs/not-a-uuid',
            '/episodes/999999',
            '/albums/not-a-ulid',
            '/artists/not-a-ulid',
            '/playlists/not-a-uuid',
            '/podcasts/not-a-uuid',
            '/radio/stations/not-a-ulid',
        ] as $path) {
            $this
                ->get($path)
                ->assertNotFound()
                ->assertSee('<meta name="robots" content="noindex, follow">', false)
                ->assertDontSee('rel="canonical"', false);
        }
    }

    #[Test]
    public function respondNotFoundForMissingOrMalformedResourceIdsEvenWhenAuthenticated(): void
    {
        $this
            ->actingAs(User::factory()->createOne())
            ->get('/songs/999999')
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    #[Test]
    public function renderTheMetadataOfAPublishedDocument(): void
    {
        Setting::set('embedded_pages', [
            ['title' => 'Listening Guide', 'slug' => 'listening-guide', 'embed_url' => null, 'back_url' => null],
        ]);

        $this
            ->get('/document/listening-guide')
            ->assertOk()
            ->assertSee('<title>Listening Guide</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/document/listening-guide">', false)
            ->assertSee('<meta property="og:title" content="Listening Guide">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function respondNotFoundWithoutDataForAMissingDocument(): void
    {
        Setting::set('embedded_pages', [
            ['title' => 'Listening Guide', 'slug' => 'listening-guide', 'embed_url' => null, 'back_url' => null],
        ]);

        $this
            ->get('/document/missing-guide')
            ->assertNotFound()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('Listening Guide', false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function answerTheOwnerOfAPrivateSongWithoutLeakingItsMetadata(): void
    {
        $album = Album::factory()->createOne();
        $song = Song::factory()->for($album)->private()->createOne();

        $this
            ->actingAs($song->owner)
            ->get('/songs/' . $song->id)
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<title>' . e(config('app.name')) . '</title>', false)
            ->assertDontSee($song->title, false)
            ->assertDontSee($album->cover, false)
            ->assertDontSee('og:', false)
            ->assertDontSee('rel="canonical"', false);
    }

    #[Test]
    public function fallBackToTheBrandShareImageForAPublicSongWithoutCover(): void
    {
        $album = Album::factory()->createOne(['cover' => '']);
        $song = Song::factory()->for($album)->public()->createOne();

        $html = $this
            ->get('/songs/' . $song->id)
            ->assertOk()
            ->getContent();
        $matched = preg_match('/<meta property="og:image" content="([^"]+)">/', $html, $matches);

        self::assertSame(1, $matched);
        self::assertSame(static_url('img/icon.png'), $matches[1]);
        self::assertMatchesRegularExpression('#^https?://#', $matches[1]);
    }
}

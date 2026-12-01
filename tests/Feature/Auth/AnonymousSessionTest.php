<?php

namespace Tests\Feature\Auth;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Models\ConsentAcceptance;
use App\Features\Auth\Services\ConsentService;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Setting;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Consent\Concerns\ConfiguresLegalSettings;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;
use function Tests\test_path;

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
    public function doesNotCreateASessionWhenTheCapabilityIsDisabled(): void
    {
        config(['koel.misc.allow_anonymous' => false]);

        $this->startAnonymousSession()->assertNotFound();

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function requiresBothConsents(): void
    {
        $this
            ->postJson('api/me/anonymous', ['terms' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['privacy']);

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
    }

    #[Test]
    public function createsAnAnonymousSessionWithoutAnAgeFlag(): void
    {
        $this
            ->postJson('api/me/anonymous', ['terms' => true, 'privacy' => true])
            ->assertOk()
            ->assertJsonStructure(['token', 'audio-token']);

        $anonymousUser = User::query()->where('is_anonymous', true)->sole();

        self::assertEqualsCanonicalizing(
            [ConsentDocument::TERMS, ConsentDocument::PRIVACY],
            ConsentAcceptance::query()->where('user_id', $anonymousUser->id)->pluck('document')->all(),
        );
    }

    #[Test]
    public function rejectsTheSessionWhenTheLegalLinksAreMissing(): void
    {
        $this->configureLegalSettings(termsUrl: null, privacyUrl: null);

        $this->startAnonymousSession()->assertUnprocessable()->assertJsonValidationErrors(['consent']);

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
    }

    #[Test]
    public function rejectsTheSessionWhenALegalLinkIsInvalid(): void
    {
        Setting::set('legal_terms_url', 'javascript:alert(1)');

        $this
            ->startAnonymousSession()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['consent' => __('app.consent_terms_link_invalid')]);

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
        $this->assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function createsAnAnonymousSessionWithItsConsent(): void
    {
        $response = $this->startAnonymousSession()->assertOk()->assertJsonStructure(['token', 'audio-token']);

        $anonymousUser = User::query()->where('is_anonymous', true)->sole();

        self::assertSame('strange being', $anonymousUser->name);
        self::assertNotNull($anonymousUser->last_activity_at);

        $acceptances = ConsentAcceptance::query()->where('user_id', $anonymousUser->id)->get();

        self::assertCount(count(ConsentDocument::cases()), $acceptances);
        $acceptances->each(static fn (ConsentAcceptance $acceptance) => self::assertSame(
            ConsentSource::ANONYMOUS,
            $acceptance->source,
        ));

        $this->withToken($response->json('token'));

        $this->getJson('api/data')->assertOk()->assertJsonPath('current_user.is_anonymous', true);
    }

    #[Test]
    public function refreshesTheActivityMarkAtMostOnceAMinute(): void
    {
        $response = $this->startAnonymousSession();
        $anonymousUser = User::query()->where('is_anonymous', true)->sole();
        $oldActivity = now()->subMinutes(5);

        $anonymousUser->forceFill(['last_activity_at' => $oldActivity])->saveQuietly();

        $this->withToken($response->json('token'))->getJson('api/data')->assertOk();

        $firstHeartbeat = $anonymousUser->refresh()->last_activity_at;

        self::assertNotNull($firstHeartbeat);
        self::assertTrue($firstHeartbeat->greaterThan($oldActivity));

        $this->getJson('api/data')->assertOk();

        $secondHeartbeat = $anonymousUser->refresh()->last_activity_at;

        self::assertNotNull($secondHeartbeat);
        self::assertTrue($secondHeartbeat->equalTo($firstHeartbeat));
    }

    #[Test]
    public function expiresAnInactiveSessionOnItsNextRequest(): void
    {
        $response = $this->startAnonymousSession();
        $anonymousUser = User::query()->where('is_anonymous', true)->sole();

        $anonymousUser->forceFill(['last_activity_at' => now()->subHours(49)])->saveQuietly();

        $this
            ->withToken($response->json('token'))
            ->getJson('api/data')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'anonymous_session_expired');

        $this->assertModelMissing($anonymousUser);
        self::assertDatabaseCount('consent_acceptances', 0);
    }

    #[Test]
    public function prunesExpiredSessionsAndKeepsActiveOnes(): void
    {
        $this->startAnonymousSession();
        $this->startAnonymousSession();

        $expired = User::query()->where('is_anonymous', true)->oldest('id')->firstOrFail();
        $active = User::query()->where('is_anonymous', true)->latest('id')->firstOrFail();

        $expired->forceFill(['last_activity_at' => now()->subHours(49)])->saveQuietly();

        $this->artisan('koel:prune-anonymous-sessions')->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelExists($active);
    }

    #[Test]
    public function prunesOnlyAnonymousSessions(): void
    {
        $this->startAnonymousSession();
        $expired = User::query()->where('is_anonymous', true)->sole();
        $expired->forceFill(['last_activity_at' => now()->subHours(49)])->saveQuietly();

        $realUser = create_user();

        $this->artisan('koel:prune-anonymous-sessions')->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelExists($realUser);
    }

    #[Test]
    public function transfersTheAnonymousConsentToTheAccount(): void
    {
        $response = $this->startAnonymousSession();
        $user = create_user(['email' => 'listener@example.com', 'password' => 'secret']);

        $this
            ->withToken($response->json('token'))
            ->postJson('api/me', ['email' => 'listener@example.com', 'password' => 'secret'])
            ->assertOk()
            ->assertJsonStructure(['token', 'audio-token']);

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
        self::assertCount(
            count(ConsentDocument::cases()),
            ConsentAcceptance::query()->where('user_id', $user->id)->get(),
        );
        self::assertFalse(app(ConsentService::class)->isPending($user));
    }

    #[Test]
    public function discardsTheDraftWhenTheLegalTextsChangedBeforeSigningUp(): void
    {
        $response = $this->startAnonymousSession();
        $user = create_user(['email' => 'listener@example.com', 'password' => 'secret']);

        Setting::set('legal_version', '2027-01');

        $this
            ->withToken($response->json('token'))
            ->postJson('api/me', ['email' => 'listener@example.com', 'password' => 'secret'])
            ->assertOk();

        self::assertSame(0, User::query()->where('is_anonymous', true)->count());
        self::assertSame(0, ConsentAcceptance::query()->where('user_id', $user->id)->count());
        self::assertFalse(app(ConsentService::class)->isPending($user));
    }

    #[Test]
    public function keepsAnonymousSessionsOutOfTheUserList(): void
    {
        $admin = create_admin();

        $this->startAnonymousSession();
        $anonymousUser = User::query()->where('is_anonymous', true)->sole();

        $emails = collect($this->getAs('api/users', $admin)->assertOk()->json())->pluck('email');

        self::assertNotContains($anonymousUser->email, $emails);
    }

    #[Test]
    public function onlyListsPublicContent(): void
    {
        $owner = create_user();

        $publicArtist = Artist::factory()->for($owner)->createOne(['name' => 'Public Artist']);
        $privateArtist = Artist::factory()->for($owner)->createOne(['name' => 'Private Artist']);

        $publicAlbum = Album::factory()->for($owner)->for($publicArtist)->createOne(['name' => 'Public Album']);
        $privateAlbum = Album::factory()->for($owner)->for($privateArtist)->createOne(['name' => 'Private Album']);

        $publicSong = Song::factory()
            ->for($owner, 'owner')
            ->public()
            ->createOne([
                'album_id' => $publicAlbum->id,
                'artist_id' => $publicArtist->id,
                'artist_name' => $publicArtist->name,
            ]);
        $privateSong = Song::factory()
            ->for($owner, 'owner')
            ->private()
            ->createOne([
                'album_id' => $privateAlbum->id,
                'artist_id' => $privateArtist->id,
                'artist_name' => $privateArtist->name,
            ]);

        $this->withToken($this->startAnonymousSession()->json('token'));

        $songIds = collect($this->getJson('api/songs')->assertOk()->json('data'))->pluck('id');
        self::assertContains($publicSong->id, $songIds);
        self::assertNotContains($privateSong->id, $songIds);

        $albumNames = collect($this->getJson('api/albums')->assertOk()->json('data'))->pluck('name');
        self::assertContains('Public Album', $albumNames);
        self::assertNotContains('Private Album', $albumNames);

        $artistNames = collect($this->getJson('api/artists')->assertOk()->json('data'))->pluck('name');
        self::assertContains('Public Artist', $artistNames);
        self::assertNotContains('Private Artist', $artistNames);

        $this->getJson("api/songs/{$publicSong->id}")->assertOk();
        $this
            ->getJson("api/songs/{$privateSong->id}")
            ->assertForbidden()
            ->assertJsonPath('message', __('auth::anonymous.forbidden'));
    }

    #[Test]
    public function rejectsForbiddenActionsWithATranslatedMessage(): void
    {
        $owner = create_user();
        $song = Song::factory()->for($owner, 'owner')->public()->createOne();

        $this->withToken($this->startAnonymousSession()->json('token'));

        $forbiddenMessage = __('auth::anonymous.forbidden');

        $this
            ->postJson('api/playlists', ['name' => 'Mine'])
            ->assertForbidden()
            ->assertJsonPath('message', $forbiddenMessage);
        $this->postJson('api/favorites', ['type' => 'songs', 'ids' => [$song->id]])->assertForbidden();
        $this->postJson('api/interaction/like', ['song' => $song->id])->assertForbidden();
        $this->postJson('api/upload', [])->assertForbidden();
        $this->putJson('api/settings/media-path', ['media_path' => '/tmp'])->assertForbidden();
        $this->getJson('api/users')->assertForbidden()->assertJsonPath('message', $forbiddenMessage);
        $this
            ->getJson("api/songs/{$song->id}/download-url")
            ->assertForbidden()
            ->assertJsonPath('message', $forbiddenMessage);
    }

    #[Test]
    public function allowsPlaybackMutations(): void
    {
        $owner = create_user();
        $song = Song::factory()->for($owner, 'owner')->public()->createOne();

        $this->withToken($this->startAnonymousSession()->json('token'));

        $this->postJson('api/interaction/play', ['song' => $song->id])->assertCreated();
        $this->putJson('api/queue/state', ['songs' => [$song->id]])->assertNoContent();
        $this->patchJson('api/me/preferences', ['key' => 'volume', 'value' => 5])->assertNoContent();
    }

    #[Test]
    public function streamsPublicAudioButRefusesPrivateAudio(): void
    {
        $owner = create_user();
        $publicSong = Song::factory()
            ->for($owner, 'owner')
            ->public()
            ->createOne([
                'path' => test_path('songs/blank.mp3'),
            ]);
        $privateSong = Song::factory()->for($owner, 'owner')->private()->createOne();

        $audioToken = $this->startAnonymousSession()->json('audio-token');

        ob_start();

        try {
            $this->get("play/{$publicSong->id}?t={$audioToken}", [
                'Range' => 'bytes=0-1',
            ])->assertStatus(Response::HTTP_PARTIAL_CONTENT);
        } finally {
            ob_end_clean();
        }

        $this->get("play/{$privateSong->id}?t={$audioToken}")->assertForbidden();
    }

    private function startAnonymousSession(): TestResponse
    {
        return $this->postJson('api/me/anonymous', [
            'terms' => true,
            'privacy' => true,
        ]);
    }
}

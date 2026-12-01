<?php

namespace Tests\Feature\KoelPlus;

use App\Models\RadioStation;
use App\Models\Setting;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\PlusTestCase;

use function Tests\create_admin;
use function Tests\create_manager;
use function Tests\create_user;
use function Tests\sandbox_path;
use function Tests\test_path;

class VerifiedPublishingTest extends PlusTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Http::fake(['*' => Http::response('', 200, ['Content-Type' => 'audio/mpeg'])]);
    }

    #[Test]
    public function unverifiedUserWithPlusCannotPublishSong(): void
    {
        $owner = create_user();
        $song = Song::factory()->for($owner, 'owner')->private()->createOne();

        $this->putAs('api/songs/publicize', ['songs' => [$song->id]], $owner)->assertForbidden();

        self::assertFalse($song->refresh()->is_public);
    }

    #[Test]
    public function unverifiedUserWithPlusCannotUnpublishSong(): void
    {
        $owner = create_user();
        $song = Song::factory()->for($owner, 'owner')->public()->createOne();

        $this->putAs('api/songs/privatize', ['songs' => [$song->id]], $owner)->assertForbidden();

        self::assertTrue($song->refresh()->is_public);
    }

    #[Test]
    public function unverifiedUserWithPlusCannotPublishRadioStation(): void
    {
        $owner = create_user();

        $this->postAs(
            '/api/radio/stations',
            [
                'url' => 'https://example.com/stream',
                'name' => 'Test Station',
                'is_public' => true,
            ],
            $owner,
        )->assertForbidden();

        self::assertFalse(RadioStation::query()->where('name', 'Test Station')->exists());
    }

    #[Test]
    public function unverifiedUserWithPlusCannotUnpublishRadioStation(): void
    {
        $owner = create_user();
        $station = RadioStation::factory()->for($owner)->createOne(['is_public' => true]);

        $this->putAs(
            "/api/radio/stations/{$station->id}",
            [
                'url' => $station->url,
                'name' => $station->name,
                'is_public' => false,
            ],
            $owner,
        )->assertForbidden();

        self::assertTrue($station->refresh()->is_public);
    }

    #[Test]
    public function nonAdminCannotChangeVerifiedFlag(): void
    {
        $manager = create_manager();
        $user = User::factory()->for($manager, 'invitedBy')->createOne(['invitation_accepted_at' => null]);

        $this->putAs(
            "api/users/{$user->public_id}",
            [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'verified' => true,
            ],
            $manager,
        )->assertForbidden();

        self::assertFalse($user->refresh()->verified);
    }

    #[Test]
    public function userCannotVerifyThemselves(): void
    {
        $user = create_user();

        $this->putAs(
            'api/me',
            [
                'name' => $user->name,
                'email' => $user->email,
                'verified' => true,
            ],
            $user,
        )->assertOk();

        self::assertFalse($user->refresh()->verified);
    }

    #[Test]
    public function adminCanChangeVerifiedFlag(): void
    {
        $admin = create_admin();
        $user = create_user();

        $this->putAs(
            "api/users/{$user->public_id}",
            [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'verified' => true,
            ],
            $admin,
        )->assertSuccessful();

        self::assertTrue($user->refresh()->verified);

        $this->putAs(
            "api/users/{$user->public_id}",
            [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'verified' => false,
            ],
            $admin,
        )->assertSuccessful();

        self::assertFalse($user->refresh()->verified);
    }

    #[Test]
    public function unverifiedUserUploadsPrivateEvenWithMakeUploadsPublicPreference(): void
    {
        Setting::set('media_path', sandbox_path('media'));

        $user = create_user(['preferences' => ['make_uploads_public' => true]]);

        $this->postAs(
            'api/upload',
            [
                'file' => UploadedFile::fake()->createWithContent('song.mp3', File::get(test_path('songs/full.mp3'))),
            ],
            $user,
        )->assertSuccessful();

        /** @var Song $song */
        $song = Song::query()->latest()->first();

        self::assertFalse($song->is_public);
    }

    #[Test]
    public function verifiedUserUploadsPublicWithMakeUploadsPublicPreference(): void
    {
        Setting::set('media_path', sandbox_path('media'));

        $user = create_user(['verified' => true, 'preferences' => ['make_uploads_public' => true]]);

        $this->postAs(
            'api/upload',
            [
                'file' => UploadedFile::fake()->createWithContent('song.mp3', File::get(test_path('songs/full.mp3'))),
            ],
            $user,
        )->assertSuccessful();

        /** @var Song $song */
        $song = Song::query()->latest()->first();

        self::assertTrue($song->is_public);
    }
}

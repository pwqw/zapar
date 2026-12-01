<?php

namespace Tests\Feature\Support;

use App\Models\Organization;
use App\Models\RadioStation;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_guest;
use function Tests\create_user;

class RadioMediaSourcesCspTest extends TestCase
{
    #[Test]
    public function allowsTheOriginsOfTheStationsTheUserCanSee(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user();
        $otherUser = create_user();

        RadioStation::factory()->createOne([
            'is_public' => true,
            'stream_origins' => ['https://public.example.com', 'https://public.example.com:8443'],
        ]);

        RadioStation::factory()->for($user)->createOne([
            'is_public' => false,
            'stream_origins' => ['https://own.example.com'],
        ]);

        RadioStation::factory()->for($otherUser)->createOne([
            'is_public' => false,
            'stream_origins' => ['https://foreign.example.com'],
        ]);

        $mediaSources = $this->mediaSourcesFor($user);

        self::assertContains("'self'", $mediaSources);
        self::assertContains('blob:', $mediaSources);
        self::assertContains('https://public.example.com', $mediaSources);
        self::assertContains('https://public.example.com:8443', $mediaSources);
        self::assertContains('https://own.example.com', $mediaSources);
        self::assertNotContains('https://foreign.example.com', $mediaSources);
        self::assertNotContains('*', $mediaSources);
        self::assertNotContains('https:', $mediaSources);
        self::assertNotContains('http:', $mediaSources);
    }

    #[Test]
    public function leavesTheHeaderOutForANonHtmlResponse(): void
    {
        config(['csp.enabled' => true]);

        $this
            ->withoutVite()
            ->get('/manifest.json')
            ->assertOk()
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    #[Test]
    public function truncatesTheOriginsOverTheConfiguredLimitAndLogsTheCounts(): void
    {
        config([
            'csp.enabled' => true,
            'csp.media_src_max_origins' => 8,
        ]);

        Log::spy();

        foreach (range(1, 9) as $index) {
            RadioStation::factory()->createOne([
                'is_public' => true,
                'stream_origins' => [sprintf('https://media-%02d.example.com', $index)],
            ]);
        }

        $mediaSources = $this->mediaSourcesFor(create_user());

        self::assertCount(10, $mediaSources);
        self::assertContains('https://media-08.example.com', $mediaSources);
        self::assertNotContains('https://media-09.example.com', $mediaSources);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(static function (string $message, array $context = []): bool {
                return $context === ['limit' => 8, 'found' => 9] && !str_contains($message, 'example.com');
            });
    }

    #[Test]
    public function doesNotAllowPublicStationsFromAnotherOrganization(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user();
        $foreignOrganization = Organization::factory()->createOne();
        $foreignUser = create_user(['organization_id' => $foreignOrganization->id]);

        RadioStation::factory()->for($user)->createOne([
            'is_public' => false,
            'stream_origins' => ['https://own.example.com'],
        ]);

        RadioStation::factory()->for($foreignUser)->createOne([
            'is_public' => true,
            'stream_origins' => ['https://foreign-organization.example.com'],
        ]);

        $mediaSources = $this->mediaSourcesFor($user);

        self::assertContains('https://own.example.com', $mediaSources);
        self::assertNotContains('https://foreign-organization.example.com', $mediaSources);
    }

    #[Test]
    public function doesNotAllowPublicStationsWhenTheUserOptedOutOfPublicMedia(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user(['preferences' => ['include_public_media' => false]]);
        $neighbor = create_user();

        RadioStation::factory()->for($user)->createOne([
            'is_public' => false,
            'stream_origins' => ['https://own.example.com'],
        ]);

        RadioStation::factory()->for($neighbor)->createOne([
            'is_public' => true,
            'stream_origins' => ['https://neighbor.example.com'],
        ]);

        $mediaSources = $this->mediaSourcesFor($user);

        self::assertContains('https://own.example.com', $mediaSources);
        self::assertNotContains('https://neighbor.example.com', $mediaSources);
    }

    #[Test]
    public function aGuestOnlyReceivesTheOriginsOfPublicStations(): void
    {
        config(['csp.enabled' => true]);

        $guest = create_guest();
        $owner = create_user();
        $foreignOrganization = Organization::factory()->createOne();
        $foreignUser = create_user(['organization_id' => $foreignOrganization->id]);

        RadioStation::factory()->for($owner)->createOne([
            'is_public' => true,
            'stream_origins' => ['https://public.example.com'],
        ]);

        RadioStation::factory()->for($owner)->createOne([
            'is_public' => false,
            'stream_origins' => ['https://private.example.com'],
        ]);

        RadioStation::factory()->for($foreignUser)->createOne([
            'is_public' => true,
            'stream_origins' => ['https://foreign-public.example.com'],
        ]);

        $mediaSources = $this->mediaSourcesFor($guest);

        self::assertContains('https://public.example.com', $mediaSources);
        self::assertNotContains('https://private.example.com', $mediaSources);
        self::assertNotContains('https://foreign-public.example.com', $mediaSources);
    }

    #[Test]
    public function treatsCorruptStoredOriginsAsNoOrigins(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user();

        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => '*',
        ]);

        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => 123,
        ]);

        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => ['a' => 1],
        ]);

        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => ['*', 'https:', 'ok'],
        ]);

        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => ['https://valid.example.com'],
        ]);

        self::assertSame(["'self'", 'blob:', 'https://valid.example.com'], $this->mediaSourcesFor($user));
    }

    #[Test]
    public function rejectsOriginsWithOutOfRangePorts(): void
    {
        config(['csp.enabled' => true]);

        $user = create_user();

        RadioStation::factory()->for($user)->createOne([
            'stream_origins' => [
                'https://zero.example.com:0',
                'https://too-high.example.com:65536',
                'https://valid.example.com:8443',
            ],
        ]);

        self::assertSame(["'self'", 'blob:', 'https://valid.example.com:8443'], $this->mediaSourcesFor($user));
    }

    /**
     * @return list<string>
     */
    private function mediaSourcesFor(User $user): array
    {
        $response = $this->withToken($user->createToken('koel')->plainTextToken)->withoutVite()->get('/');
        $response->assertOk();

        $header = $response->headers->get('Content-Security-Policy-Report-Only');
        self::assertNotNull($header);

        self::assertSame(1, preg_match('/media-src ([^;]+)/', $header, $matches));

        $sources = explode(' ', $matches[1]);

        foreach ($sources as $source) {
            self::assertNotSame('*', $source);
        }

        return $sources;
    }
}

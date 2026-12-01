<?php

namespace Tests\Feature;

use App\Enums\Acl\Role;
use App\Http\Integrations\iTunes\Requests\LookupPodcastRequest;
use PHPUnit\Framework\Attributes\Test;
use Saloon\Http\Faking\MockResponse;
use Saloon\Laravel\Saloon;
use Tests\TestCase;

use function Tests\create_user;

class AddPodcastFromApplePodcastsTest extends TestCase
{
    #[Test]
    public function refuseAnApplePodcastsLinkWithoutAPublicFeed(): void
    {
        Saloon::fake([LookupPodcastRequest::class => MockResponse::make(body: ['resultCount' => 0, 'results' => []])]);

        $user = create_user();
        $user->syncRoles(Role::USER);

        $this
            ->postAs(
                'api/podcasts',
                [
                    'url' => 'https://podcasts.apple.com/us/podcast/exclusive/id123',
                ],
                $user,
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('url');
    }
}

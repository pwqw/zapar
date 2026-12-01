<?php

namespace Tests\Feature\Support;

use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Models\Embed;
use App\Models\Song;
use App\Services\Streamer\Adapters\LocalStreamerAdapter;
use App\Services\Transcoding\LocalTranscodingStrategy;
use App\Values\EmbedOptions;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_user;

class ContentSecurityPolicyTest extends TestCase
{
    #[Test]
    public function sendsNoHeaderAndNoNonceWhenDisabled(): void
    {
        config(['csp.enabled' => false]);

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only')
            ->assertDontSee('nonce=', false);

        $this
            ->view('sso-callback', ['loginResponse' => []])
            ->assertSee('<script>', false)
            ->assertDontSee('nonce=', false);
    }

    #[Test]
    public function sendsABaselinePolicyInReportOnlyMode(): void
    {
        config(['csp.enabled' => true]);

        $response = $this->withoutVite()->get('/');

        $response
            ->assertOk()
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeader('Content-Security-Policy-Report-Only');

        $header = $response->headers->get('Content-Security-Policy-Report-Only');

        self::assertStringContainsString("default-src 'self'", $header);
        self::assertStringContainsString("frame-ancestors 'self'", $header);
    }

    #[Test]
    public function stampsTheNonceIntoEveryInlineScript(): void
    {
        config(['csp.enabled' => true]);

        $response = $this->withoutVite()->get('/');
        $header = $response->headers->get('Content-Security-Policy-Report-Only');

        self::assertSame(1, preg_match("/'nonce-([A-Za-z0-9]{32})'/", $header, $matches));

        $nonce = $matches[1];
        $nonceAttribute = sprintf('nonce="%s"', $nonce);
        $html = $response->getContent();

        self::assertSame(3, preg_match_all('/<script(?![^>]*\ssrc=)/', $html));
        self::assertSame(3, substr_count($html, $nonceAttribute));

        $ssoCallback = (string) $this->view('sso-callback', ['loginResponse' => []]);

        self::assertSame(1, preg_match_all('/<script(?![^>]*\ssrc=)/', $ssoCallback));
        self::assertStringContainsString($nonceAttribute, $ssoCallback);
    }

    #[Test]
    public function scopesTheEmbedFrameAncestorsToTheEmbedRequest(): void
    {
        config([
            'csp.enabled' => true,
            'csp.embed_frame_ancestors' => ['https://blog.example.com'],
            'koel.clean_urls.enabled' => true,
        ]);

        $this->withoutVite();

        $embedHeader = $this->get('/embed/01J0000000000000000000000/options')->headers->get(
            'Content-Security-Policy-Report-Only',
        );

        self::assertStringContainsString('frame-ancestors https://blog.example.com', $embedHeader);

        $pageHeader = $this->get('/')->headers->get('Content-Security-Policy-Report-Only');

        self::assertStringContainsString("frame-ancestors 'self'", $pageHeader);
        self::assertStringNotContainsString('https://blog.example.com', $pageHeader);
    }

    #[Test]
    public function keepsTheDefaultFrameAncestorsForHashBasedEmbeds(): void
    {
        config([
            'csp.enabled' => true,
            'csp.embed_frame_ancestors' => ['https://blog.example.com'],
            'koel.clean_urls.enabled' => false,
        ]);

        $header = $this->withoutVite()->get('/')->headers->get('Content-Security-Policy-Report-Only');

        self::assertStringContainsString("frame-ancestors 'self'", $header);
        self::assertStringNotContainsString('https://blog.example.com', $header);
    }

    #[Test]
    public function sendsNoPolicyOnTheEmbedPathWhenDisabled(): void
    {
        config([
            'csp.enabled' => false,
            'koel.clean_urls.enabled' => true,
        ]);

        $this
            ->withoutVite()
            ->get('/embed/01J0000000000000000000000/options')
            ->assertOk()
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    #[Test]
    public function includesTheDirectivesRegisteredByAFeature(): void
    {
        $this->app->register(new class($this->app) extends BaseFeatureServiceProvider {
            public function cspDirectives(CspDirectiveRegistry $registry): void
            {
                $registry->register('csp-test-feature-provider', 'media-src', 'https://media.example.com');
            }
        });
        config(['csp.enabled' => true]);

        $response = $this->withoutVite()->get('/');

        self::assertStringContainsString(
            'media-src https://media.example.com',
            $response->headers->get('Content-Security-Policy-Report-Only'),
        );
    }

    #[Test]
    public function leavesANonHtmlEmbedStreamWithoutAHeader(): void
    {
        config(['csp.enabled' => true, 'csp.embed_frame_ancestors' => ['*']]);

        $song = Song::factory()->for(create_user(), 'owner')->createOne();
        $embed = Embed::factory()->for($song->owner)->embedding($song)->createOne();

        $url = URL::temporarySignedRoute('embeds.stream', now()->addDay(), [
            'embed' => $embed->id,
            'song' => $song->id,
            'options' => EmbedOptions::make()->encrypt(),
        ]);

        $this->mock(LocalTranscodingStrategy::class)->expects('getPreviewLocation')->never();
        $this->mock(LocalStreamerAdapter::class)->expects('stream')->andReturn(response()->noContent());

        $this
            ->get($url)
            ->assertNoContent()
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }
}

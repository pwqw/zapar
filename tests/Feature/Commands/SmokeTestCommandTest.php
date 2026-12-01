<?php

namespace Tests\Feature\Commands;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SmokeTestCommandTest extends TestCase
{
    #[Test]
    public function passesWhenHttpDatabaseAndCacheAreHealthy(): void
    {
        Http::fake(['*' => Http::response('pong', 200)]);

        $this
            ->artisan('zapar:smoke-test')
            ->expectsOutputToContain('HTTP check passed')
            ->expectsOutputToContain('Database check passed')
            ->expectsOutputToContain('Cache check passed')
            ->assertSuccessful();
    }

    #[Test]
    public function failsWhenHttpDoesNotReturn200(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $this->artisan('zapar:smoke-test')->expectsOutputToContain('returned 500')->assertFailed();
    }

    #[Test]
    public function retriesAgainstLocalhostWhenThePublicUrlCannotConnect(): void
    {
        $attempts = 0;

        Http::fake(static function (Request $request) use (&$attempts) {
            $attempts++;

            if ($attempts === 1) {
                throw new ConnectionException('Connection refused');
            }

            return Http::response('pong', 200);
        });

        $this
            ->artisan('zapar:smoke-test')
            ->expectsOutputToContain('HTTP check passed: http://127.0.0.1/api/ping returned 200.')
            ->assertSuccessful();

        self::assertSame(2, $attempts);
        Http::assertSentCount(1);
        Http::assertSent(
            static fn (Request $request): bool => $request->url() === 'http://127.0.0.1/api/ping'
            && $request->hasHeader('Host', 'localhost'),
        );
    }

    #[Test]
    public function failsWhenTheFallbackAlsoFails(): void
    {
        Http::fake(static function () {
            throw new ConnectionException('Connection refused');
        });

        $this->artisan('zapar:smoke-test')->expectsOutputToContain('HTTP check failed')->assertFailed();
    }
}

<?php

namespace Tests\Unit\Services\Radio;

use App\Services\Radio\RadioStationOriginResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RadioStationOriginResolverTest extends TestCase
{
    #[Test]
    public function pinsTheValidatedPublicIpOnEveryRedirectHop(): void
    {
        $pinnedAddresses = [];

        Http::fake([
            'https://stream.example.com/live' => static function (Request $request, array $options) use (
                &$pinnedAddresses,
            ) {
                $pinnedAddresses[(string) $request->url()] = $options['curl'][CURLOPT_RESOLVE] ?? [];

                return Http::response('', 302, ['Location' => 'https://cdn.example.com/live']);
            },
            'https://cdn.example.com/live' => static function (Request $request, array $options) use (
                &$pinnedAddresses,
            ) {
                $pinnedAddresses[(string) $request->url()] = $options['curl'][CURLOPT_RESOLVE] ?? [];

                return Http::response('', 200, ['Content-Type' => 'audio/mpeg']);
            },
        ]);

        $origins = $this->app->make(RadioStationOriginResolver::class)->resolve('https://stream.example.com/live');

        self::assertSame(['https://stream.example.com', 'https://cdn.example.com'], $origins);
        self::assertSame(['stream.example.com:443:203.0.113.1'], $pinnedAddresses['https://stream.example.com/live']);
        self::assertSame(['cdn.example.com:443:203.0.113.1'], $pinnedAddresses['https://cdn.example.com/live']);
    }
}

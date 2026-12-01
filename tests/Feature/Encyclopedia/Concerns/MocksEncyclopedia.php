<?php

namespace Tests\Feature\Encyclopedia\Concerns;

use App\Services\Contracts\Encyclopedia;
use App\Services\Integrations\LastfmService;
use App\Services\Integrations\NullEncyclopedia;
use Mockery\MockInterface;

trait MocksEncyclopedia
{
    private function mockLastfm(): LastfmService&MockInterface
    {
        $provider = $this->mock(LastfmService::class);

        $this->app->instance(Encyclopedia::class, $provider);

        return $provider;
    }

    private function useNullEncyclopedia(): void
    {
        $this->app->instance(Encyclopedia::class, new NullEncyclopedia());
    }
}

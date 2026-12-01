<?php

namespace Tests\Feature\ShareMetadata;

use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShareMetadataTestWithCleanUrlsDisabledTest extends TestCase
{
    #[Test]
    public function serveTheLaravelNotFoundBecauseTheRouteIsNotRegistered(): void
    {
        $this->get('/songs/' . Str::uuid())->assertNotFound()->assertDontSee('<div id="app">', false);
    }
}

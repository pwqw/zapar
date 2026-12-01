<?php

namespace App\Features\Branding\Http\Controllers;

use App\Features\Branding\Services\BrandingIdentityService;
use App\Http\Controllers\Controller;

class GetBrandingIdentityController extends Controller
{
    public function __construct(
        private readonly BrandingIdentityService $service,
    ) {}

    public function __invoke()
    {
        return response()->json($this->service->resolved());
    }
}

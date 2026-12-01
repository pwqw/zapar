<?php

namespace App\Features\Auth\Http\Controllers;

use App\Features\Auth\Services\ConsentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ConsentConfigController extends Controller
{
    public function __construct(
        private readonly ConsentService $consentService,
    ) {}

    public function __invoke(): JsonResponse
    {
        return response()->json($this->consentService->configuration()->toArray());
    }
}

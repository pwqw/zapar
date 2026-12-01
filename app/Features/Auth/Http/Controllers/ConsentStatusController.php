<?php

namespace App\Features\Auth\Http\Controllers;

use App\Features\Auth\Enums\ConsentDocument;
use App\Features\Auth\Services\ConsentService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;

class ConsentStatusController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly ConsentService $consentService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(): JsonResponse
    {
        $configuration = $this->consentService->configuration();

        return response()->json([
            'pending' => $this->consentService->isPending($this->user),
            'required' => array_map(
                static fn (ConsentDocument $document): string => $document->toApiValue(),
                ConsentDocument::cases(),
            ),
            'version' => $configuration->version,
            'fingerprint' => $configuration->fingerprint(),
        ]);
    }
}

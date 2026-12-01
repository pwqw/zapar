<?php

namespace App\Features\Auth\Http\Controllers;

use App\Features\Auth\Enums\ConsentSource;
use App\Features\Auth\Http\Requests\AcceptConsentRequest;
use App\Features\Auth\Services\ConsentService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;

class AcceptConsentController extends Controller
{
    /** @param User $user */
    public function __construct(
        private readonly ConsentService $consentService,
        private readonly Authenticatable $user,
    ) {}

    public function __invoke(AcceptConsentRequest $request): JsonResponse
    {
        $this->consentService->recordAcceptance($this->user, ConsentSource::UPDATE);

        return response()->json([
            'pending' => false,
            'accepted_at' => now()->toIso8601String(),
        ]);
    }
}

<?php

namespace App\Features\Auth\Http\Controllers;

use App\Features\Auth\Http\Requests\CreateAnonymousSessionRequest;
use App\Features\Auth\Services\AnonymousSessionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\App;

class CreateAnonymousSessionController extends Controller
{
    public function __construct(
        private readonly AnonymousSessionService $anonymousSessions,
    ) {}

    public function __invoke(CreateAnonymousSessionRequest $request): JsonResponse
    {
        $locale = $request->string('locale')->toString();

        if ($locale !== '') {
            App::setLocale($locale);
        }

        return response()->json($this->anonymousSessions->start()->toArray());
    }
}

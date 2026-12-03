<?php

namespace App\Features\Auth\Http\Controllers;

use App\Attributes\RequiresPlus;
use App\Features\Auth\Exceptions\ConsentUnavailableException;
use App\Features\Auth\Exceptions\GoogleIdTokenException;
use App\Features\Auth\Http\Requests\GoogleMobileLoginRequest;
use App\Features\Auth\Services\GoogleMobileSsoService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

#[RequiresPlus]
class GoogleMobileLoginController extends Controller
{
    public function __construct(
        private readonly GoogleMobileSsoService $ssoService,
    ) {}

    public function __invoke(GoogleMobileLoginRequest $request): JsonResponse
    {
        try {
            return response()->json($this->ssoService->login($request->string('id_token')->toString()));
        } catch (GoogleIdTokenException $e) {
            return response()->json(['message' => $e->getMessage(), 'code' => $e->errorCode], 401);
        } catch (ConsentUnavailableException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'code' => ConsentUnavailableException::CODE,
            ], ConsentUnavailableException::STATUS);
        }
    }
}

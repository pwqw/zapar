<?php

namespace App\Features\Encyclopedia\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RuntimeException;

class ProviderNotConfiguredException extends RuntimeException implements ShouldntReport
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => __('encyclopedia::messages.provider_not_configured'),
            'reason' => 'provider_not_configured',
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}

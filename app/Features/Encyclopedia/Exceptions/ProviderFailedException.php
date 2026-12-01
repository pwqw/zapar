<?php

namespace App\Features\Encyclopedia\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RuntimeException;
use Throwable;

class ProviderFailedException extends RuntimeException implements ShouldntReport
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('The encyclopedia provider request failed.', previous: $previous);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => __('encyclopedia::messages.provider_failed'),
            'reason' => 'provider_failed',
        ], Response::HTTP_BAD_GATEWAY);
    }
}

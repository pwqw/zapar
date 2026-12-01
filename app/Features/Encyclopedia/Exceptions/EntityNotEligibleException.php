<?php

namespace App\Features\Encyclopedia\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RuntimeException;

class EntityNotEligibleException extends RuntimeException implements ShouldntReport
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => __('encyclopedia::messages.not_eligible'),
            'reason' => 'not_eligible',
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}

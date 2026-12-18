<?php

namespace App\Http\Controllers;

use App\Exceptions\HandoverException;
use App\Exceptions\ReviewDisputeException;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function domainErrorResponse(HandoverException|ReviewDisputeException $e): JsonResponse
    {
        return response()->json([
            'message' => $e->getMessage(),
            'error_code' => $e->errorCode(),
        ], $e->statusCode());
    }
}

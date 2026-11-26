<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * A domain rule violation (e.g. insufficient funds). Rendered as:
 * { "message": "...", "error_code": "INSUFFICIENT_FUNDS" } with HTTP 422 by default.
 */
class BusinessException extends Exception
{
    public function __construct(string $message, public readonly string $errorCode, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'error_code' => $this->errorCode,
        ], $this->status);
    }
}

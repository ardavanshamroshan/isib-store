<?php

namespace Modules\Order\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IdempotencyConflictException extends Exception
{
    public static function mismatchedPayload(string $idempotencyKey): self
    {
        return new self(
            "Idempotency-Key [{$idempotencyKey}] was already used with a different checkout payload."
        );
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}

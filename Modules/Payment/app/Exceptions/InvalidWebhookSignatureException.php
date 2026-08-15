<?php

namespace Modules\Payment\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidWebhookSignatureException extends Exception
{
    public static function invalid(): self
    {
        return new self('Invalid webhook signature.');
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 401);
    }
}

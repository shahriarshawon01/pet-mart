<?php

namespace App\Core\Billing;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A business-rule failure in billing (shown to the user as a 422 with a plain message). */
class BillingException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['status' => false, 'message' => $this->getMessage()], 422);
    }
}

<?php

namespace App\Core\Billing;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Thrown when a member has no credit left for a feature. Rendered with code QUOTA_EXCEEDED so the app can offer plans. */
class QuotaExceededException extends RuntimeException
{
    public function __construct(public readonly string $featureKey)
    {
        parent::__construct('You have used all of this feature in your current plan. Upgrade your plan to continue.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'code' => 'QUOTA_EXCEEDED',
            'feature' => $this->featureKey,
            'message' => $this->getMessage(),
        ], 402);
    }
}

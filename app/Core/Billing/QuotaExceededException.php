<?php

namespace App\Core\Billing;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when a member cannot spend a credit. Rendered with code QUOTA_EXCEEDED so the app can offer plans.
 * reason: no_plan  = the current plan does not include the feature (offer plans);
 *         used_up  = the plan has it but every credit is spent (offer a top-up pack or a bigger plan).
 */
class QuotaExceededException extends RuntimeException
{
    public const NO_PLAN = 'no_plan';

    public const USED_UP = 'used_up';

    public function __construct(public readonly string $featureKey, public readonly string $reason = self::NO_PLAN)
    {
        parent::__construct($reason === self::USED_UP
            ? 'You have used all of this feature in your current plan. Add a top-up pack or choose a bigger plan to continue.'
            : 'Your current plan does not include this. Choose a plan to continue.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'code' => 'QUOTA_EXCEEDED',
            'feature' => $this->featureKey,
            'reason' => $this->reason,
            'message' => $this->getMessage(),
        ], 402);
    }
}

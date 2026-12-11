<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StripeBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, StripeBillingService $stripeBillingService): JsonResponse
    {
        try {
            $result = $stripeBillingService->handleWebhook(
                $request->getContent(),
                $request->header('Stripe-Signature')
            );

            return response()->json([
                'success' => true,
                'received' => true,
                'data' => $result,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RazorpayBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayBillingService $razorpayBillingService): JsonResponse
    {
        try {
            $result = $razorpayBillingService->handleWebhook(
                $request->getContent(),
                $request->header('X-Razorpay-Signature'),
                $request->header('X-Razorpay-Event-Id')
            );

            return response()->json([
                'success' => true,
                'received' => true,
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}

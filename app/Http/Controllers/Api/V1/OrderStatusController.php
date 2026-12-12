<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Orders\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function show(Request $request, string $orderNumber): JsonResponse
    {
        $token = trim((string) ($request->query('token') ?: $request->header('X-Order-Token', '')));

        if ($token === '') {
            return response()->json(['message' => 'Access token is required.'], 401);
        }

        $order = $this->orderService->findByNumberAndToken(strtoupper(trim($orderNumber)), $token);

        if (! $order) {
            return response()->json(['message' => 'Order not found or invalid token.'], 404);
        }

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'payment_status' => $order->payment_status->value,
            'delivery_status' => $order->delivery_status->value,
            'total_usd' => number_format((float) $order->total_usd, 2, '.', ''),
            'currency' => $order->currency,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ]);
    }
}

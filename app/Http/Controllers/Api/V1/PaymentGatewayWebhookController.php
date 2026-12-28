<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentGatewayWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayManager $manager,
    ) {
    }

    public function handle(Request $request, string $gateway): Response
    {
        $result = $this->manager->handleWebhook($gateway, $request);

        return response($result->responseBody, $result->httpStatus)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

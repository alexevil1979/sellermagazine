<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payments\FKWalletService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FKWalletWebhookController extends Controller
{
    public function __construct(
        private readonly FKWalletService $fkWalletService,
    ) {
    }

    public function handle(Request $request): Response
    {
        $result = $this->fkWalletService->handleWebhook($request);

        return response($result->responseBody, $result->httpStatus)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
    ) {
    }

    public function pay(Request $request, string $locale, string $orderNumber): RedirectResponse
    {
        $plainToken = trim((string) $request->input('token', ''));
        $customerId = auth('customer')->id();

        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->firstOrFail();

        $authorizedByToken = $plainToken !== ''
            && hash_equals((string) $order->public_access_token_hash, hash('sha256', $plainToken));
        $authorizedByOwner = $customerId !== null && (int) $order->customer_id === (int) $customerId;

        abort_unless($authorizedByToken || $authorizedByOwner, 403);

        try {
            $gatewayCode = $request->filled('gateway') ? (string) $request->input('gateway') : null;
            $init = $this->gatewayManager->createPayment($order, $gatewayCode, $request->ip());

            if ($init->provider === 'fkwallet_direct') {
                return redirect()->route('store.order.show', array_filter([
                    'locale' => $locale,
                    'orderNumber' => $order->order_number,
                    'token' => $authorizedByToken ? $plainToken : null,
                ]))->with('status', 'Payment reference created for FKWallet direct transfer. Once verified by webhook/server check, your order will be fulfilled.');
            }

            return redirect()->away($init->paymentUrl);
        } catch (PaymentGatewayException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }
    }

    public function handleReturn(Request $request, string $locale, string $result): RedirectResponse
    {
        // Security: Client-side redirect NEVER confirms payment.
        $orderNumber = strtoupper(trim((string) $request->query('MERCHANT_ORDER_ID', $request->query('order_id', ''))));

        $message = $result === 'success'
            ? 'Payment redirect received. Final confirmation happens strictly via server-side gateway verification; refresh your order status below.'
            : 'Payment was cancelled or returned an error. You may retry payment from your order page.';

        if ($orderNumber !== '') {
            return redirect()->route('store.order-lookup', ['locale' => $locale])
                ->withInput(['order_number' => $orderNumber])
                ->with('status', $message);
        }

        return redirect()->route('store.order-lookup', ['locale' => $locale])
            ->with('status', $message);
    }
}

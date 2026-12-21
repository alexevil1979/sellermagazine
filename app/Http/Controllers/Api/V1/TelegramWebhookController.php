<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Telegram\Bot\TelegramUpdateRouter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private readonly TelegramUpdateRouter $router,
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        $configuredSecret = (string) config('telegram.webhook_secret', '');
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if ($configuredSecret === '' || $providedSecret === '' || ! hash_equals($configuredSecret, $providedSecret)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized webhook request.'], 403);
        }

        $payload = $request->all();
        $updateId = $payload['update_id'] ?? null;

        if ($updateId !== null) {
            $dedupeKey = 'tg_update:' . (string) $updateId;
            if (! Cache::add($dedupeKey, 1, 300)) {
                return response()->json(['ok' => true, 'duplicate' => true]);
            }
        }

        try {
            $this->router->handle($payload);
        } catch (Throwable $e) {
            Log::error('Telegram webhook processing error', [
                'update_id' => $updateId,
                'error' => $e->getMessage(),
            ]);
        }

        // Always return 200 OK to prevent Telegram retry storms
        return response()->json(['ok' => true]);
    }
}

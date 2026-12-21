<?php

namespace App\Http\Middleware;

use App\Services\Telegram\TelegramInitDataValidator;
use App\Services\Telegram\TelegramUserService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class VerifyTelegramWebApp
{
    public function __construct(
        private readonly TelegramInitDataValidator $validator,
        private readonly TelegramUserService $users,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $initData = (string) ($request->header('X-Telegram-Init-Data') ?: $request->input('init_data', ''));
        $verified = $this->validator->validate($initData);

        if ($verified === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid or expired Telegram WebApp authorization data.',
            ], 401);
        }

        $tgUser = $this->users->upsertFromPayload($verified['user']);
        App::setLocale($tgUser->preferred_locale ?: config('store.default_locale', 'en'));

        $request->attributes->set('telegram_user', $tgUser);
        $request->attributes->set('telegram_start_param', $verified['start_param']);

        return $next($request);
    }
}

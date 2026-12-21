<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TelegramMiniAppPageController extends Controller
{
    public function index(): View
    {
        return view('telegram.miniapp', [
            'brandName' => (string) config('store.brand_name', 'VaultKey Digital'),
            'supportTelegram' => (string) config('store.support_telegram', '@vaultkey_support'),
        ]);
    }
}

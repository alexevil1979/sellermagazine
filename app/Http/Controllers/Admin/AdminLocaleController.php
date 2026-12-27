<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminLocaleController extends Controller
{
    public function switch(Request $request): RedirectResponse
    {
        $allowed = array_keys((array) config('admin.locales', ['ru' => 'RU', 'en' => 'EN']));

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in($allowed)],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('admin_locale', $locale);

        $fallback = '/' . config('admin.path', 'admin');

        return redirect()
            ->back(fallback: $fallback)
            ->withCookie(cookie('admin_locale', $locale, 60 * 24 * 365));
    }
}

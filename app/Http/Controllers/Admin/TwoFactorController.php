<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;
use InvalidArgumentException;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactorService,
    ) {
    }

    public function showSetup(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.challenge');
        }

        $secret = $request->session()->get('admin_2fa_setup_secret');
        if (! is_string($secret) || $secret === '') {
            $secret = $this->twoFactorService->generateSecret();
            $request->session()->put('admin_2fa_setup_secret', $secret);
        }

        $qrSvg = $this->twoFactorService->generateQrCodeSvg($user, $secret);

        return view('admin.2fa.setup', [
            'secret' => $secret,
            'qrSvg' => $qrSvg,
            'user' => $user,
        ]);
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        /** @var User $user */
        $user = auth()->user();
        $secret = (string) $request->session()->get('admin_2fa_setup_secret', '');

        if ($secret === '') {
            return redirect()->route('admin.2fa.setup')->withErrors(['code' => 'Setup session expired. Please scan again.']);
        }

        try {
            $recoveryCodes = $this->twoFactorService->enableForUser($user, $secret, $validated['code']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        $request->session()->forget('admin_2fa_setup_secret');
        $request->session()->put('admin_2fa_verified', true);
        Cookie::queue($this->twoFactorService->issueTrustCookie($user));
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        return redirect('/' . config('admin.path', 'admin'))
            ->with('recovery_codes', $recoveryCodes);
    }

    public function showChallenge(): View|RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.2fa.setup');
        }

        return view('admin.2fa.challenge', ['user' => $user]);
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        /** @var User $user */
        $user = auth()->user();

        if (! $this->twoFactorService->verifyForUser($user, $validated['code'])) {
            return back()->withErrors(['code' => 'Invalid authenticator or recovery code.']);
        }

        $request->session()->put('admin_2fa_verified', true);
        Cookie::queue($this->twoFactorService->issueTrustCookie($user));
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        return redirect()->intended('/' . config('admin.path', 'admin'));
    }
}

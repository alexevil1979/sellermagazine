<?php

namespace App\Http\Controllers\Web;

use App\Enums\CustomerStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Audit\AuditLogService;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notifications,
    ) {
    }

    public function showLogin(string $locale): View
    {
        return view('store.auth.login');
    }

    public function login(Request $request, string $locale): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        if (Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('store.account', ['locale' => $locale]));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __('store.auth.invalid_credentials')]);
    }

    public function showRegister(string $locale): View
    {
        return view('store.auth.register');
    }

    public function register(Request $request, string $locale): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower(trim($validated['email']));
        $existing = Customer::query()->where('email', $email)->first();

        if ($existing && ! empty($existing->password)) {
            return back()->withInput($request->only('name', 'email', 'telegram'))
                ->withErrors(['email' => __('validation.unique', ['attribute' => 'email'])]);
        }

        if ($existing) {
            $existing->update([
                'name' => trim($validated['name']),
                'telegram' => ($validated['telegram'] ?? null) ?: $existing->telegram,
                'password' => Hash::make($validated['password']),
                'preferred_locale' => $locale,
            ]);
            $customer = $existing;
        } else {
            $customer = Customer::create([
                'name' => trim($validated['name']),
                'email' => $email,
                'telegram' => ($validated['telegram'] ?? null) ?: null,
                'password' => Hash::make($validated['password']),
                'preferred_locale' => $locale,
                'status' => CustomerStatus::Active,
            ]);
        }

        $this->auditLogService->log(
            action: 'customer.registered',
            auditable: $customer,
            newValues: ['email' => $customer->email],
            actorType: 'customer',
        );

        $this->notifications->notifyCustomerRegistered($customer);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('store.account', ['locale' => $locale]);
    }

    public function logout(Request $request, string $locale): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('store.home', ['locale' => $locale]);
    }
}

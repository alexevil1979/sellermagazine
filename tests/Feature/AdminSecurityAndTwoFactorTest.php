<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Security\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminSecurityAndTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function createStaff(UserRole $role, bool $with2fa = false): User
    {
        $secret = $with2fa ? app(TwoFactorService::class)->generateSecret() : null;

        return User::create([
            'name' => $role->label(),
            'email' => $role->value . '@vaultkey.test',
            'password' => Hash::make('Secret123!'),
            'role' => $role,
            'is_active' => true,
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $with2fa ? ['AAAAA-BBBBB'] : null,
            'two_factor_confirmed_at' => $with2fa ? now() : null,
        ]);
    }

    public function test_two_factor_service_enables_and_verifies_totp_and_recovery_codes(): void
    {
        $user = $this->createStaff(UserRole::SuperAdmin, with2fa: false);
        /** @var TwoFactorService $twoFactor */
        $twoFactor = app(TwoFactorService::class);

        $secret = $twoFactor->generateSecret();
        $svg = $twoFactor->generateQrCodeSvg($user, $secret);
        $this->assertStringContainsString('<svg', $svg);

        $validOtp = (new Google2FA())->getCurrentOtp($secret);
        $recovery = $twoFactor->enableForUser($user, $secret, $validOtp);

        $this->assertCount(8, $recovery);
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
        $this->assertTrue($twoFactor->verifyForUser($user->fresh(), $validOtp));
        $this->assertFalse($twoFactor->verifyForUser($user->fresh(), '000000'));

        // Recovery code works once, then is consumed
        $codeToUse = $recovery[0];
        $this->assertTrue($twoFactor->verifyForUser($user->fresh(), $codeToUse));
        $this->assertFalse($twoFactor->verifyForUser($user->fresh(), $codeToUse));
    }

    public function test_admin_2fa_middleware_and_ip_whitelist_enforcement(): void
    {
        $no2faUser = $this->createStaff(UserRole::SuperAdmin, with2fa: false);
        $this->actingAs($no2faUser, 'web')
            ->get('/admin')
            ->assertRedirect('/admin/2fa/setup');

        $enabledUser = $this->createStaff(UserRole::Administrator, with2fa: true);
        $this->app['session']->flush();
        $this->actingAs($enabledUser, 'web')
            ->get('/admin')
            ->assertRedirect('/admin/2fa/challenge');

        $this->actingAs($enabledUser, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin')
            ->assertStatus(200);

        // IP whitelist blocks non-listed IP
        config(['admin.ip_whitelist' => ['203.0.113.10']]);
        $this->actingAs($enabledUser, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.5'])
            ->get('/admin')
            ->assertStatus(403);
    }

    public function test_filament_panel_allows_all_routes_for_super_admin(): void
    {
        $this->seed();
        $superAdmin = $this->createStaff(UserRole::SuperAdmin, with2fa: true);

        $superAdminRoutes = [
            '/admin',
            '/admin/categories',
            '/admin/products',
            '/admin/orders',
            '/admin/customers',
            '/admin/payments',
            '/admin/suppliers',
            '/admin/supplier-purchases',
            '/admin/digital-inventories',
            '/admin/refunds',
            '/admin/support-tickets',
            '/admin/audit-logs',
            '/admin/users',
            '/admin/reports-page',
            '/admin/settings-page',
        ];
        foreach ($superAdminRoutes as $route) {
            $this->actingAs($superAdmin, 'web')
                ->withSession(['admin_2fa_verified' => true])
                ->get($route)
                ->assertStatus(200);
        }
    }

    public function test_filament_panel_enforces_rbac_for_support(): void
    {
        $support = $this->createStaff(UserRole::Support, with2fa: true);

        $this->actingAs($support, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/support-tickets')
            ->assertStatus(200);
        $this->actingAs($support, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/customers')
            ->assertStatus(200);
        $this->actingAs($support, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/digital-inventories')
            ->assertStatus(403);
        $this->actingAs($support, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/payments')
            ->assertStatus(403);
        $this->actingAs($support, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/settings-page')
            ->assertStatus(403);
    }

    public function test_filament_panel_enforces_rbac_for_accountant(): void
    {
        $accountant = $this->createStaff(UserRole::Accountant, with2fa: true);

        $this->actingAs($accountant, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/payments')
            ->assertStatus(200);
        $this->actingAs($accountant, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/refunds')
            ->assertStatus(200);
        $this->actingAs($accountant, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/reports-page')
            ->assertStatus(200);
        $this->actingAs($accountant, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/digital-inventories')
            ->assertStatus(403);
        $this->actingAs($accountant, 'web')
            ->withSession(['admin_2fa_verified' => true])
            ->get('/admin/settings-page')
            ->assertStatus(403);
    }
}

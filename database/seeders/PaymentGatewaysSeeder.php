<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class PaymentGatewaysSeeder extends Seeder
{
    public function run(): void
    {
        $gateways = [
            ['code' => 'fk_merchant', 'name' => 'FKWallet / FreeKassa', 'enabled' => true, 'sort_order' => 10],
            ['code' => 'freekassa_sbp', 'name' => 'FreeKassa (СБП / QR)', 'enabled' => false, 'sort_order' => 20],
            ['code' => 'freekassa_card', 'name' => 'FreeKassa (Карты РФ)', 'enabled' => false, 'sort_order' => 25],
            ['code' => 'freekassa_world_card', 'name' => 'FreeKassa (VISA / MasterCard USD)', 'enabled' => false, 'sort_order' => 30],
            ['code' => 'nowpayments', 'name' => 'NOWPayments (Crypto USDT / BTC)', 'enabled' => false, 'sort_order' => 40],
            ['code' => 'exnode', 'name' => 'Exnode (Crypto USDT TRC20)', 'enabled' => false, 'sort_order' => 45],
            ['code' => 'platega', 'name' => 'Platega (СБП / Карты)', 'enabled' => false, 'sort_order' => 50],
            ['code' => 'cashera', 'name' => 'Cashera (СБП / Карты / Crypto)', 'enabled' => false, 'sort_order' => 55],
            ['code' => 'pally', 'name' => 'Pally.info (PayPalych)', 'enabled' => false, 'sort_order' => 60],
            ['code' => 'oneplat', 'name' => '1Plat.cash', 'enabled' => false, 'sort_order' => 65],
            ['code' => 'friendlypay_card', 'name' => 'Friendly Pay (Карты)', 'enabled' => false, 'sort_order' => 70],
            ['code' => 'friendlypay_sbp', 'name' => 'Friendly Pay (СБП)', 'enabled' => false, 'sort_order' => 75],
            ['code' => 'overpay', 'name' => 'Overpay (СБП / FPS)', 'enabled' => false, 'sort_order' => 80],
            ['code' => 'overpay_card', 'name' => 'Overpay (Карты)', 'enabled' => false, 'sort_order' => 85],
            ['code' => 'betatransfer', 'name' => 'BetaTransfer', 'enabled' => false, 'sort_order' => 90],
            ['code' => 'stripe', 'name' => 'Stripe (Cards)', 'enabled' => false, 'sort_order' => 95],
        ];

        foreach ($gateways as $row) {
            PaymentGateway::query()->firstOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'enabled' => $row['enabled'],
                    'test_mode' => false,
                    'sort_order' => $row['sort_order'],
                    'min_amount_usd' => 0,
                    'extra_commission_percent' => 0,
                    'config' => [],
                ]
            );
        }
    }
}

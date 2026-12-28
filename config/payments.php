<?php

return [
    'default_usd_rub_rate' => (float) env('PAYMENTS_USD_RUB_RATE', 90.0),
    'default_rub_per_uah' => (float) env('PAYMENTS_RUB_PER_UAH', 2.15),
    'timeout_seconds' => (int) env('PAYMENTS_TIMEOUT_SECONDS', 25),

    'map' => [
        'fk_merchant' => \App\Services\Payments\Drivers\FKWalletDriver::class,
        'freekassa_sbp' => \App\Services\Payments\Drivers\FreekassaDriver::class,
        'freekassa_card' => \App\Services\Payments\Drivers\FreekassaDriver::class,
        'freekassa_world_card' => \App\Services\Payments\Drivers\FreekassaDriver::class,
        'nowpayments' => \App\Services\Payments\Drivers\NowPaymentsDriver::class,
        'exnode' => \App\Services\Payments\Drivers\ExnodeDriver::class,
        'platega' => \App\Services\Payments\Drivers\PlategaDriver::class,
        'cashera' => \App\Services\Payments\Drivers\CasheraDriver::class,
        'pally' => \App\Services\Payments\Drivers\PallyDriver::class,
        'oneplat' => \App\Services\Payments\Drivers\OnePlatDriver::class,
        'friendlypay_card' => \App\Services\Payments\Drivers\FriendlyPayDriver::class,
        'friendlypay_sbp' => \App\Services\Payments\Drivers\FriendlyPayDriver::class,
        'overpay' => \App\Services\Payments\Drivers\OverpayDriver::class,
        'overpay_card' => \App\Services\Payments\Drivers\OverpayDriver::class,
        'betatransfer' => \App\Services\Payments\Drivers\BetaTransferDriver::class,
        'stripe' => \App\Services\Payments\Drivers\StripeDriver::class,
    ],

    'families' => [
        'freekassa' => ['freekassa_sbp', 'freekassa_card', 'freekassa_world_card', 'fk_merchant'],
        'friendlypay' => ['friendlypay_card', 'friendlypay_sbp'],
        'overpay' => ['overpay', 'overpay_card'],
    ],
];

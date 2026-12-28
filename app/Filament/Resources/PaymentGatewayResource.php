<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentGatewayResource\Pages;
use App\Models\PaymentGateway;
use App\Services\Payments\Support\BetaTransferDirections;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentGatewayResource extends Resource
{
    protected static ?string $model = PaymentGateway::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-library';
    protected static ?int $navigationSort = 0;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.payment_gateways.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.payment_gateways.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.payment_gateways.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.payment_gateways.section_general'))
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->label(__('admin.payment_gateways.code'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(64)
                        ->disabled(fn (string $operation): bool => $operation === 'edit')
                        ->dehydrated(),
                    Forms\Components\TextInput::make('name')
                        ->label(__('admin.payment_gateways.name'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),
                    Forms\Components\Toggle::make('enabled')
                        ->label(__('admin.payment_gateways.enabled')),
                    Forms\Components\Toggle::make('test_mode')
                        ->label(__('admin.payment_gateways.test_mode')),
                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('admin.fields.sort_order'))
                        ->numeric()
                        ->default(100),
                    Forms\Components\TextInput::make('min_amount_usd')
                        ->label(__('admin.payment_gateways.min_amount_usd'))
                        ->numeric()
                        ->prefix('$')
                        ->default(0)
                        ->minValue(0)
                        ->step(0.01),
                    Forms\Components\TextInput::make('extra_commission_percent')
                        ->label(__('admin.payment_gateways.extra_commission_percent'))
                        ->numeric()
                        ->suffix('%')
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(100)
                        ->step(0.01),
                    Forms\Components\Placeholder::make('webhook_url')
                        ->label(__('admin.payment_gateways.webhook_url'))
                        ->content(fn (?PaymentGateway $record): string => $record ? $record->webhookUrl() : url('/api/v1/webhooks/payments/{gateway}')),
                ]),

            Forms\Components\Section::make(__('admin.payment_gateways.section_freekassa'))
                ->columns(2)
                ->visible(fn (Get $get): bool => in_array(strtolower(trim((string) $get('code'))), ['fk_merchant', 'freekassa_sbp', 'freekassa_card', 'freekassa_world_card'], true))
                ->schema([
                    Forms\Components\TextInput::make('config.shop_id')->label('Shop ID (Merchant ID)')->numeric(),
                    Forms\Components\TextInput::make('config.api_key')->label('API Key')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.secret_word_1')->label('Secret Word 1 (SCI)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.secret_word_2')->label('Secret Word 2 (Webhook)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.payment_method')->label('Payment Method ID (i)')->numeric()->helperText('SBP=44, Card RU=36, VISA USD=32'),
                    Forms\Components\TextInput::make('config.currency')->label('Currency')->default('RUB')->maxLength(8),
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://api.fk.life/v1')->maxLength(500),
                    Forms\Components\TextInput::make('config.fallback_ip')->label('Fallback Payer IP')->maxLength(45),
                    Forms\Components\Toggle::make('config.verify_webhook_ip')->label('Verify Webhook IP')->default(true),
                    Forms\Components\Placeholder::make('fk_env_note')->label(__('admin.payment_gateways.env_fallback_label'))->content(__('admin.payment_gateways.env_fallback_note')),
                ]),

            Forms\Components\Section::make('NOWPayments')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'nowpayments')
                ->schema([
                    Forms\Components\TextInput::make('config.api_key')->label('API Key')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.ipn_secret')->label('IPN Secret (Webhook HMAC-SHA512)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.pay_currency')->label('Default Pay Currency')->placeholder('usdttrc20')->maxLength(64),
                ]),

            Forms\Components\Section::make('Exnode')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'exnode')
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://my.exnode.io')->maxLength(500),
                    Forms\Components\TextInput::make('config.merchant_uuid')->label('Merchant UUID')->maxLength(255),
                    Forms\Components\TextInput::make('config.api_public')->label('ApiPublic')->maxLength(2048),
                    Forms\Components\TextInput::make('config.api_private')->label('ApiPrivate')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.token')->label('Token')->default('USDTTRC')->maxLength(64),
                    Forms\Components\TextInput::make('config.webhook_secret')->label('Webhook Secret')->password()->revealable()->maxLength(2048),
                    Forms\Components\Toggle::make('config.strict_currency')->label('Strict Currency')->default(true),
                    Forms\Components\Toggle::make('config.auto_redirect')->label('Auto Redirect')->default(true),
                ]),

            Forms\Components\Section::make('Platega')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'platega')
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://app.platega.io')->maxLength(500),
                    Forms\Components\TextInput::make('config.api_create_path')->label('Create Path')->default('/v2/transaction/process')->maxLength(255),
                    Forms\Components\TextInput::make('config.merchant_id')->label('X-MerchantId')->maxLength(255),
                    Forms\Components\TextInput::make('config.secret')->label('X-Secret')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.currency')->label('Currency')->default('RUB')->maxLength(8),
                    Forms\Components\TextInput::make('config.payment_method')->label('Payment Method (optional)')->maxLength(64),
                    Forms\Components\TextInput::make('config.webhook_token_key')->label('Webhook Token Key')->maxLength(128),
                    Forms\Components\TextInput::make('config.webhook_token_value')->label('Webhook Token Value')->password()->revealable()->maxLength(1024),
                ]),

            Forms\Components\Section::make('Cashera')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'cashera')
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://api.cashera.cash/api/v1')->maxLength(500),
                    Forms\Components\Select::make('config.payment_method')->label('Payment Method')->options([
                        '' => 'Any',
                        'sbp' => 'СБП',
                        'card' => 'Card (min 100 RUB)',
                        'mastercard' => 'Mastercard',
                        'crypto' => 'Crypto',
                        'cryptobot' => 'CryptoBot',
                    ])->default('sbp'),
                    Forms\Components\TextInput::make('config.api_key')->label('X-Api-Key')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.api_secret')->label('X-Secret')->password()->revealable()->maxLength(2048),
                    Forms\Components\Toggle::make('config.confirm_status')->label('Confirm status via GET API on webhook')->default(true),
                ]),

            Forms\Components\Section::make('Pally.info (PayPalych)')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'pally')
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://pally.info')->maxLength(500),
                    Forms\Components\TextInput::make('config.currency')->label('Currency')->default('RUB')->maxLength(8),
                    Forms\Components\TextInput::make('config.api_key')->label('Bearer API Key')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.webhook_secret')->label('Webhook Secret (HMAC)')->password()->revealable()->maxLength(2048),
                ]),

            Forms\Components\Section::make('1Plat.cash')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'oneplat')
                ->schema([
                    Forms\Components\Select::make('config.mode')->label('Mode')->options(['form' => 'Hosted Form (/init_form)', 'invoice' => 'Invoice (/init_invoice)'])->default('form'),
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://api.1payment.com')->maxLength(500),
                    Forms\Components\TextInput::make('config.partner_id')->label('Partner ID')->maxLength(255),
                    Forms\Components\TextInput::make('config.project_id')->label('Project ID')->maxLength(255),
                    Forms\Components\TextInput::make('config.api_key')->label('API Key')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.signature_key')->label('Webhook Signature Key (optional)')->password()->revealable()->maxLength(2048),
                ]),

            Forms\Components\Section::make('Friendly Pay')
                ->columns(2)
                ->visible(fn (Get $get): bool => in_array(strtolower(trim((string) $get('code'))), ['friendlypay_card', 'friendlypay_sbp'], true))
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://pay.friendlypay.io/api')->maxLength(500),
                    Forms\Components\Select::make('config.transaction_type')->label('Type')->options(['card' => 'Card', 'sbp' => 'SBP'])->default('card'),
                    Forms\Components\TextInput::make('config.api_token')->label('API Token (x-fp-api-token)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.secret_key')->label('Secret Key (HMAC, optional)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.currency')->label('Currency')->default('RUB')->maxLength(8),
                    Forms\Components\Toggle::make('config.amount_in_minor_units')->label('Amount in minor units (kopecks)')->default(true),
                ]),

            Forms\Components\Section::make('Overpay')
                ->columns(2)
                ->visible(fn (Get $get): bool => in_array(strtolower(trim((string) $get('code'))), ['overpay', 'overpay_card'], true))
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://api-pay.overpay.io')->maxLength(500),
                    Forms\Components\Select::make('config.payment_method')->label('Method')->options(['fps' => 'SBP / FPS', 'card' => 'Card'])->default('fps'),
                    Forms\Components\TextInput::make('config.merchant_id')->label('Merchant ID')->maxLength(255),
                    Forms\Components\TextInput::make('config.project_id')->label('Project ID')->maxLength(255),
                    Forms\Components\TextInput::make('config.secret')->label('Secret')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.currency')->label('Currency')->default('RUB')->maxLength(8),
                    Forms\Components\TextInput::make('config.api_username')->label('API Username (Basic auth)')->maxLength(255),
                    Forms\Components\TextInput::make('config.api_password')->label('API Password (Basic auth)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.certificate_path')->label('mTLS Certificate Path (.pfx / .crt)')->maxLength(500),
                    Forms\Components\TextInput::make('config.certificate_password')->label('Certificate Password')->password()->revealable()->maxLength(2048),
                ]),

            Forms\Components\Section::make('BetaTransfer')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'betatransfer')
                ->schema([
                    Forms\Components\TextInput::make('config.api_base_url')->label('API Base URL')->default('https://merchant.betatransfer.io/api')->maxLength(500),
                    Forms\Components\TextInput::make('config.payment_path')->label('Payment Path')->default('/payment')->maxLength(255),
                    Forms\Components\TextInput::make('config.token')->label('API Public Token')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.secret_key')->label('API Secret Key')->password()->revealable()->maxLength(2048),
                    Forms\Components\Select::make('config.signature_mode')->label('Signature Mode')->options([
                        'all_post' => 'all_post',
                        'all_post_alpha' => 'all_post_alpha',
                        'explicit' => 'explicit',
                    ])->default('all_post'),
                    Forms\Components\TextInput::make('config.signature_fields')->label('Signature Fields (explicit)')->maxLength(255),
                    Forms\Components\Repeater::make('config.payment_directions')
                        ->label(__('admin.payment_gateways.directions'))
                        ->default(BetaTransferDirections::defaultRows())
                        ->columnSpanFull()
                        ->columns(4)
                        ->schema([
                            Forms\Components\TextInput::make('code')->label('Code')->disabled()->dehydrated(),
                            Forms\Components\TextInput::make('client_label')->label('Label')->required(),
                            Forms\Components\TextInput::make('order_currency')->label('Currency')->disabled()->dehydrated(),
                            Forms\Components\Toggle::make('enabled')->label(__('admin.payment_gateways.enabled')),
                            Forms\Components\TextInput::make('min_order')->label('Min Order')->numeric()->disabled()->dehydrated(),
                            Forms\Components\TextInput::make('order_to_rub')->label('Order→RUB')->numeric(),
                            Forms\Components\TextInput::make('min_rub')->label('Min RUB')->numeric(),
                        ])
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->collapsible(),
                ]),

            Forms\Components\Section::make('Stripe')
                ->columns(2)
                ->visible(fn (Get $get): bool => strtolower(trim((string) $get('code'))) === 'stripe')
                ->schema([
                    Forms\Components\TextInput::make('config.secret_key')->label('Secret Key (sk_...)')->password()->revealable()->maxLength(2048),
                    Forms\Components\TextInput::make('config.webhook_secret')->label('Webhook Secret (whsec_...)')->password()->revealable()->maxLength(2048),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('code')->label(__('admin.payment_gateways.code'))->searchable()->copyable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label(__('admin.payment_gateways.name'))->searchable()->sortable(),
                Tables\Columns\ToggleColumn::make('enabled')->label(__('admin.payment_gateways.enabled')),
                Tables\Columns\ToggleColumn::make('test_mode')->label(__('admin.payment_gateways.test_mode')),
                Tables\Columns\TextColumn::make('min_amount_usd')->label(__('admin.payment_gateways.min_amount_usd'))->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('extra_commission_percent')
                    ->label(__('admin.payment_gateways.extra_commission_percent'))
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2, '.', '') . '%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('webhook_url')
                    ->label(__('admin.payment_gateways.webhook_url'))
                    ->state(fn (PaymentGateway $record): string => $record->webhookUrl())
                    ->copyable()
                    ->limit(36)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('enabled')->label(__('admin.payment_gateways.enabled')),
                Tables\Filters\TernaryFilter::make('test_mode')->label(__('admin.payment_gateways.test_mode')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('enableSelected')
                        ->label(__('admin.payment_gateways.bulk_enable'))
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['enabled' => true]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('disableSelected')
                        ->label(__('admin.payment_gateways.bulk_disable'))
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['enabled' => false]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentGateways::route('/'),
            'create' => Pages\CreatePaymentGateway::route('/create'),
            'edit' => Pages\EditPaymentGateway::route('/{record}/edit'),
        ];
    }
}

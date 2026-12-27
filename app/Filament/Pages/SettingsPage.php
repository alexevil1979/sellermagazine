<?php

namespace App\Filament\Pages;

use App\Services\Audit\AuditLogService;
use App\Services\Settings\SettingsService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?int $navigationSort = 2;
    protected static string $view = 'filament.pages.settings-page';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.settings.nav');
    }

    public function getTitle(): string
    {
        return __('admin.pages.settings.title');
    }

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('settings.view') ?? false;
    }

    public function mount(SettingsService $settings): void
    {
        $this->form->fill([
            'brand_name' => $settings->get('store.brand_name', config('store.brand_name')),
            'brand_domain' => $settings->get('store.brand_domain', config('store.brand_domain')),
            'support_email' => $settings->get('store.support_email', config('store.support_email')),
            'support_telegram' => $settings->get('store.support_telegram', config('store.support_telegram')),
            'seo_title' => $settings->get('seo.default_title', ''),
            'seo_description' => $settings->get('seo.default_description', ''),
            'google_analytics_id' => $settings->get('seo.google_analytics_id', ''),
            'google_site_verification' => $settings->get('seo.google_site_verification', ''),
            'yandex_metrika_id' => $settings->get('seo.yandex_metrika_id', ''),
            'yandex_verification' => $settings->get('seo.yandex_verification', ''),
            'fkwallet_mode' => $settings->get('payments.fkwallet_mode', config('fkwallet.mode', 'fk_merchant')),
            'fkwallet_markup_percent' => $settings->get('catalog.fkwallet_markup_percent', '10'),
            'fkwallet_fixed_markup_usd' => $settings->get('catalog.fkwallet_fixed_markup_usd', '0'),
            'fkwallet_excluded_root_ids' => $settings->get('catalog.fkwallet_excluded_root_ids', '1,825,826'),
            'fk_verification_meta' => $settings->get('payments.verification_meta', ''),
            'fk_verification_filename' => $settings->get('payments.verification_filename', ''),
            'fk_verification_content' => $settings->get('payments.verification_content', ''),
            'email_enabled' => (bool) $settings->get('notifications.email_enabled', true),
            'telegram_enabled' => (bool) $settings->get('notifications.telegram_enabled', false),
            'telegram_admin_chat_id' => $settings->get('telegram.admin_chat_id', config('telegram.admin_chat_id')),
            'telegram_bot_username' => $settings->get('telegram.bot_username', config('telegram.bot_username')),
            'telegram_mini_app_url' => $settings->get('telegram.mini_app_url', config('telegram.mini_app_url')),
            'telegram_admin_ids' => $settings->get('telegram.admin_ids', implode(',', (array) config('telegram.admin_ids', []))),
        ]);
    }

    public function form(Form $form): Form
    {
        $canEdit = auth()->user()?->hasPermission('settings.update') ?? false;

        return $form
            ->schema([
                Forms\Components\Section::make(__('admin.pages.settings.section_brand'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('brand_name')->label(__('admin.pages.settings.brand_name'))->required()->disabled(! $canEdit),
                        Forms\Components\TextInput::make('brand_domain')->label(__('admin.pages.settings.brand_domain'))->required()->disabled(! $canEdit),
                        Forms\Components\TextInput::make('support_email')->label(__('admin.pages.settings.support_email'))->email()->required()->disabled(! $canEdit),
                        Forms\Components\TextInput::make('support_telegram')->label(__('admin.pages.settings.support_telegram'))->disabled(! $canEdit),
                    ]),
                Forms\Components\Section::make(__('admin.pages.settings.section_seo'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('seo_title')->label(__('admin.pages.settings.seo_title'))->disabled(! $canEdit),
                        Forms\Components\TextInput::make('google_analytics_id')->label(__('admin.pages.settings.ga_id'))->placeholder('G-XXXXXXXXXX')->disabled(! $canEdit),
                        Forms\Components\TextInput::make('google_site_verification')->label(__('admin.pages.settings.gsc_verification'))->disabled(! $canEdit),
                        Forms\Components\TextInput::make('yandex_metrika_id')->label(__('admin.pages.settings.yandex_metrika_id'))->placeholder('101234567')->numeric()->disabled(! $canEdit),
                        Forms\Components\TextInput::make('yandex_verification')->label(__('admin.pages.settings.yandex_verification'))->placeholder('verification-hash')->disabled(! $canEdit),
                        Forms\Components\Textarea::make('seo_description')->label(__('admin.pages.settings.seo_description'))->columnSpanFull()->disabled(! $canEdit),
                    ]),
                Forms\Components\Section::make(__('admin.pages.settings.section_payments'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('fkwallet_mode')
                            ->label(__('admin.pages.settings.fkwallet_mode'))
                            ->options([
                                'fk_merchant' => __('admin.pages.settings.fkwallet_mode_merchant'),
                                'fkwallet_direct' => __('admin.pages.settings.fkwallet_mode_direct'),
                            ])
                            ->required()
                            ->disabled(! $canEdit),
                        Forms\Components\TextInput::make('telegram_admin_chat_id')->label(__('admin.pages.settings.telegram_admin_chat_id'))->disabled(! $canEdit),
                        Forms\Components\Toggle::make('email_enabled')->label(__('admin.pages.settings.email_enabled'))->disabled(! $canEdit),
                        Forms\Components\Toggle::make('telegram_enabled')->label(__('admin.pages.settings.telegram_enabled'))->disabled(! $canEdit),
                        Forms\Components\TextInput::make('telegram_bot_username')
                            ->label(__('admin.pages.settings.telegram_bot_username'))
                            ->placeholder('VaultKeyDigitalBot')
                            ->disabled(! $canEdit),
                        Forms\Components\TextInput::make('telegram_mini_app_url')
                            ->label(__('admin.pages.settings.telegram_mini_app_url'))
                            ->placeholder('https://vaultkeydigital.com/tg-app')
                            ->disabled(! $canEdit),
                        Forms\Components\TextInput::make('telegram_admin_ids')
                            ->label(__('admin.pages.settings.telegram_admin_ids'))
                            ->placeholder('123456789,987654321')
                            ->helperText(__('admin.pages.settings.telegram_admin_ids_help'))
                            ->columnSpanFull()
                            ->disabled(! $canEdit),
                    ]),
                Forms\Components\Section::make(__('admin.pages.settings.section_catalog_sync'))
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('fkwallet_markup_percent')
                            ->label(__('admin.pages.settings.markup_percent'))
                            ->numeric()
                            ->suffix('%')
                            ->default(10)
                            ->required()
                            ->disabled(! $canEdit),
                        Forms\Components\TextInput::make('fkwallet_fixed_markup_usd')
                            ->label(__('admin.pages.settings.fixed_markup_usd'))
                            ->numeric()
                            ->prefix('$')
                            ->default(0)
                            ->required()
                            ->disabled(! $canEdit),
                        Forms\Components\TextInput::make('fkwallet_excluded_root_ids')
                            ->label(__('admin.pages.settings.excluded_root_ids'))
                            ->placeholder('1,825,826')
                            ->helperText(__('admin.pages.settings.excluded_root_ids_help'))
                            ->disabled(! $canEdit),
                    ]),
                Forms\Components\Section::make(__('admin.pages.settings.section_verification'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('fk_verification_meta')
                            ->label(__('admin.pages.settings.fk_verification_meta'))
                            ->placeholder('verification-hash')
                            ->disabled(! $canEdit),
                        Forms\Components\TextInput::make('fk_verification_filename')
                            ->label(__('admin.pages.settings.fk_verification_filename'))
                            ->placeholder('fk-verify.html')
                            ->disabled(! $canEdit),
                        Forms\Components\Textarea::make('fk_verification_content')
                            ->label(__('admin.pages.settings.fk_verification_content'))
                            ->rows(2)
                            ->columnSpanFull()
                            ->disabled(! $canEdit),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(SettingsService $settings, AuditLogService $audit): void
    {
        abort_unless(auth()->user()?->hasPermission('settings.update') ?? false, 403);

        $state = $this->form->getState();

        $settings->set('store.brand_name', $state['brand_name'], 'store');
        $settings->set('store.brand_domain', $state['brand_domain'], 'store');
        $settings->set('store.support_email', $state['support_email'], 'store');
        $settings->set('store.support_telegram', $state['support_telegram'] ?? '', 'store');
        $settings->set('seo.default_title', $state['seo_title'] ?? '', 'seo');
        $settings->set('seo.default_description', $state['seo_description'] ?? '', 'seo');
        $settings->set('seo.google_analytics_id', $state['google_analytics_id'] ?? '', 'seo');
        $settings->set('seo.google_site_verification', $state['google_site_verification'] ?? '', 'seo');
        $settings->set('seo.yandex_metrika_id', preg_replace('/\D+/', '', (string) ($state['yandex_metrika_id'] ?? '')) ?? '', 'seo');
        $settings->set('seo.yandex_verification', trim((string) ($state['yandex_verification'] ?? '')), 'seo');
        $settings->set('payments.fkwallet_mode', $state['fkwallet_mode'], 'payments');
        $settings->set('catalog.fkwallet_markup_percent', (string) ($state['fkwallet_markup_percent'] ?? '10'), 'catalog');
        $settings->set('catalog.fkwallet_fixed_markup_usd', (string) ($state['fkwallet_fixed_markup_usd'] ?? '0'), 'catalog');
        $settings->set('catalog.fkwallet_excluded_root_ids', trim((string) ($state['fkwallet_excluded_root_ids'] ?? '1,825,826')), 'catalog');
        $settings->set('payments.verification_meta', trim((string) ($state['fk_verification_meta'] ?? '')), 'payments');
        $settings->set('payments.verification_filename', trim((string) ($state['fk_verification_filename'] ?? '')), 'payments');
        $settings->set('payments.verification_content', (string) ($state['fk_verification_content'] ?? ''), 'payments');
        $settings->set('notifications.email_enabled', (bool) ($state['email_enabled'] ?? true), 'notifications', false, 'boolean');
        $settings->set('notifications.telegram_enabled', (bool) ($state['telegram_enabled'] ?? false), 'notifications', false, 'boolean');
        $settings->set('telegram.admin_chat_id', $state['telegram_admin_chat_id'] ?? '', 'notifications');
        $settings->set('telegram.bot_username', ltrim(trim((string) ($state['telegram_bot_username'] ?? '')), '@'), 'notifications');
        $settings->set('telegram.mini_app_url', trim((string) ($state['telegram_mini_app_url'] ?? '')), 'notifications');
        $settings->set('telegram.admin_ids', trim((string) ($state['telegram_admin_ids'] ?? '')), 'notifications');

        $audit->log('settings.updated', newValues: ['fkwallet_mode' => $state['fkwallet_mode']], actor: auth()->user());

        Notification::make()->title(__('admin.pages.settings.saved'))->success()->send();
    }
}

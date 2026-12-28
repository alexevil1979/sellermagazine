<?php

namespace App\Filament\Resources;

use App\Enums\PaymentStatus;
use App\Filament\Resources\PaymentResource\Pages;
use App\Filament\Resources\PaymentResource\RelationManagers\PaymentEventsRelationManager;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayManager;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Throwable;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.payments.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.payments.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.payments.plural');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make(__('admin.sections.payment_tx'))
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('order.order_number')->label(__('admin.fields.order_number')),
                    Infolists\Components\TextEntry::make('provider')->label(__('admin.fields.provider'))->badge(),
                    Infolists\Components\TextEntry::make('provider_transaction_id')->label(__('admin.fields.provider_tx_id'))->copyable(),
                    Infolists\Components\TextEntry::make('amount_usd')->label(__('admin.fields.amount_usd'))->money('USD'),
                    Infolists\Components\TextEntry::make('fee_usd')->label(__('admin.fields.fee_usd'))->money('USD'),
                    Infolists\Components\TextEntry::make('status')->label(__('admin.fields.status'))->badge()
                        ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                        ->color(fn (PaymentStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('idempotency_key')->label(__('admin.fields.idempotency_key'))->copyable(),
                    Infolists\Components\TextEntry::make('paid_at')->label(__('admin.fields.paid_at'))->dateTime(),
                    Infolists\Components\TextEntry::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.fields.id'))->sortable(),
                Tables\Columns\TextColumn::make('order.order_number')->label(__('admin.fields.order'))->searchable(),
                Tables\Columns\TextColumn::make('provider')->label(__('admin.fields.provider'))->badge(),
                Tables\Columns\TextColumn::make('provider_transaction_id')->label(__('admin.fields.provider_tx_id'))->searchable(),
                Tables\Columns\TextColumn::make('amount_usd')->label(__('admin.fields.amount_usd'))->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('fee_usd')->label(__('admin.fields.fee_usd'))->money('USD'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('paid_at')->label(__('admin.fields.paid_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\TernaryFilter::make('is_demo')->label(__('admin.fields.is_demo')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('sync_status')
                    ->label(__('admin.actions.check_status'))
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Pending)
                    ->action(function (Payment $record) {
                        try {
                            $res = app(PaymentGatewayManager::class)->syncPaymentStatus($record);
                            Notification::make()->title(__('admin.actions.status_prefix', ['status' => $res->status->label()]))->info()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            PaymentEventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }
}

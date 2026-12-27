<?php

namespace App\Filament\Resources;

use App\Enums\RefundStatus;
use App\Filament\Resources\RefundResource\Pages;
use App\Models\Order;
use App\Models\Refund;
use App\Services\Refunds\RefundService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RefundResource extends Resource
{
    protected static ?string $model = Refund::class;
    protected static ?string $navigationIcon = 'heroicon-o-receipt-refund';
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.refunds.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.refunds.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.refunds.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('order_id')
                ->label(__('admin.fields.order'))
                ->options(fn () => Order::query()->pluck('order_number', 'id'))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(function ($state, Forms\Set $set) {
                    $order = Order::query()->find($state);
                    if ($order) {
                        $set('customer_id', $order->customer_id);
                        $set('amount_usd', $order->total_usd);
                    }
                }),
            Forms\Components\Hidden::make('customer_id'),
            Forms\Components\TextInput::make('amount_usd')->label(__('admin.fields.amount_usd'))->numeric()->prefix('$')->required(),
            Forms\Components\Textarea::make('reason')->label(__('admin.fields.reason'))->required()->columnSpanFull(),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make(__('admin.sections.refund_details'))
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('order.order_number')->label(__('admin.fields.order')),
                    Infolists\Components\TextEntry::make('customer.email')->label(__('admin.fields.customer')),
                    Infolists\Components\TextEntry::make('amount_usd')->label(__('admin.fields.amount_usd'))->money('USD'),
                    Infolists\Components\TextEntry::make('status')->label(__('admin.fields.status'))->badge()
                        ->formatStateUsing(fn (RefundStatus $state) => $state->label())
                        ->color(fn (RefundStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('provider_refund_id')->label(__('admin.fields.provider_refund_id')),
                    Infolists\Components\TextEntry::make('processed_at')->label(__('admin.fields.processed_at'))->dateTime(),
                    Infolists\Components\TextEntry::make('reason')->label(__('admin.fields.reason'))->columnSpanFull(),
                    Infolists\Components\TextEntry::make('decision_notes')->label(__('admin.fields.decision_notes'))->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.fields.id'))->sortable(),
                Tables\Columns\TextColumn::make('order.order_number')->label(__('admin.fields.order_number'))->searchable(),
                Tables\Columns\TextColumn::make('customer.email')->label(__('admin.fields.email'))->searchable(),
                Tables\Columns\TextColumn::make('amount_usd')->label(__('admin.fields.amount_usd'))->money('USD'),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (RefundStatus $state) => $state->label())
                    ->color(fn (RefundStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('approve')
                    ->label(__('admin.actions.approve'))
                    ->color('info')
                    ->icon('heroicon-o-check')
                    ->visible(fn (Refund $record): bool => (auth()->user()?->can('approve', $record) ?? false)
                        && in_array($record->status, [RefundStatus::Requested, RefundStatus::UnderReview], true))
                    ->form([Forms\Components\Textarea::make('notes')->label(__('admin.fields.notes'))])
                    ->action(function (Refund $record, array $data) {
                        app(RefundService::class)->approve($record, auth()->user(), $data['notes'] ?? null);
                        Notification::make()->title(__('admin.actions.refund_approved'))->success()->send();
                    }),
                Tables\Actions\Action::make('complete')
                    ->label(__('admin.actions.complete'))
                    ->color('success')
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn (Refund $record): bool => (auth()->user()?->can('approve', $record) ?? false)
                        && in_array($record->status, [RefundStatus::Requested, RefundStatus::UnderReview, RefundStatus::Approved], true))
                    ->form([
                        Forms\Components\TextInput::make('provider_refund_id')->label(__('admin.fields.provider_refund_id')),
                        Forms\Components\Textarea::make('notes')->label(__('admin.fields.notes')),
                        Forms\Components\Toggle::make('revoke_codes')->label(__('admin.fields.revoke_codes'))->default(false),
                    ])
                    ->action(function (Refund $record, array $data) {
                        app(RefundService::class)->complete(
                            $record,
                            auth()->user(),
                            $data['provider_refund_id'] ?? null,
                            $data['notes'] ?? null,
                            (bool) ($data['revoke_codes'] ?? false),
                        );
                        Notification::make()->title(__('admin.actions.refund_completed'))->success()->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->label(__('admin.actions.reject'))
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn (Refund $record): bool => (auth()->user()?->can('approve', $record) ?? false)
                        && in_array($record->status, [RefundStatus::Requested, RefundStatus::UnderReview, RefundStatus::Approved], true))
                    ->form([Forms\Components\Textarea::make('notes')->label(__('admin.fields.notes'))->required()])
                    ->action(function (Refund $record, array $data) {
                        app(RefundService::class)->reject($record, auth()->user(), $data['notes']);
                        Notification::make()->title(__('admin.actions.refund_rejected'))->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRefunds::route('/'),
            'create' => Pages\CreateRefund::route('/create'),
            'view' => Pages\ViewRefund::route('/{record}'),
        ];
    }
}

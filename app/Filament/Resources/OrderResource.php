<?php

namespace App\Filament\Resources;

use App\Enums\DeliveryStatus;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers\OrderItemsRelationManager;
use App\Filament\Resources\OrderResource\RelationManagers\StatusHistoriesRelationManager;
use App\Models\DigitalInventory;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use App\Services\Orders\OrderStateMachine;
use App\Services\Payments\PaymentGatewayManager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Throwable;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.sales_crm');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.orders.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.orders.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.orders.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Textarea::make('admin_notes')->label(__('admin.fields.admin_notes'))->rows(3),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make(__('admin.sections.order_overview'))
                ->columns(3)
                ->schema([
                    Infolists\Components\TextEntry::make('order_number')->label(__('admin.fields.order_number'))->copyable(),
                    Infolists\Components\TextEntry::make('status')->label(__('admin.fields.status'))->badge()
                        ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                        ->color(fn (OrderStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('payment_status')->label(__('admin.fields.payment_status'))->badge()
                        ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                        ->color(fn (PaymentStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('delivery_status')->label(__('admin.fields.delivery_status'))->badge()
                        ->formatStateUsing(fn (DeliveryStatus $state) => $state->label())
                        ->color(fn (DeliveryStatus $state) => $state->color()),
                    Infolists\Components\TextEntry::make('total_usd')->label(__('admin.fields.total_usd'))->money('USD'),
                    Infolists\Components\TextEntry::make('fkwallet_payment_id')->label(__('admin.fields.fkwallet_payment_id')),
                    Infolists\Components\TextEntry::make('customer.name')->label(__('admin.fields.customer')),
                    Infolists\Components\TextEntry::make('customer_email')->label(__('admin.fields.email')),
                    Infolists\Components\TextEntry::make('customer_telegram')->label(__('admin.fields.telegram')),
                    Infolists\Components\TextEntry::make('client_ip')->label(__('admin.fields.client_ip')),
                    Infolists\Components\TextEntry::make('paid_at')->label(__('admin.fields.paid_at'))->dateTime(),
                    Infolists\Components\TextEntry::make('delivered_at')->label(__('admin.fields.delivered_at'))->dateTime(),
                    Infolists\Components\TextEntry::make('customer_notes')->label(__('admin.fields.customer_notes'))->columnSpanFull(),
                    Infolists\Components\TextEntry::make('admin_notes')->label(__('admin.fields.admin_notes'))->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->label(__('admin.fields.order_number'))->searchable()->sortable()->copyable(),
                Tables\Columns\TextColumn::make('customer_email')->label(__('admin.fields.email'))->searchable(),
                Tables\Columns\TextColumn::make('total_usd')->label(__('admin.fields.total_usd'))->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('admin.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label(__('admin.fields.payment_status'))
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label())
                    ->color(fn (PaymentStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('delivery_status')
                    ->label(__('admin.fields.delivery_status'))
                    ->badge()
                    ->formatStateUsing(fn (DeliveryStatus $state) => $state->label())
                    ->color(fn (DeliveryStatus $state) => $state->color()),
                Tables\Columns\IconColumn::make('is_demo')->boolean()->label(__('admin.fields.is_demo')),
                Tables\Columns\TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('admin.fields.status'))
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label(__('admin.fields.payment_status'))
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\TernaryFilter::make('is_demo')->label(__('admin.fields.is_demo')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('manual_deliver')
                    ->label(__('admin.actions.manual_deliver'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (Order $record): bool => (auth()->user()?->can('deliver', $record) ?? false)
                        && in_array($record->status, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::ManualReview], true))
                    ->form(fn (Order $record) => [
                        Forms\Components\Select::make('order_item_id')
                            ->label(__('admin.fields.order_item'))
                            ->options(fn () => $record->items()
                                ->whereColumn('delivered_quantity', '<', 'quantity')
                                ->get()
                                ->mapWithKeys(fn (OrderItem $i) => [$i->id => "{$i->sku_snapshot} ({$i->delivered_quantity}/{$i->quantity})"]))
                            ->required(),
                        Forms\Components\Select::make('existing_inventory_id')
                            ->label(__('admin.fields.existing_inventory_code'))
                            ->options(fn (Forms\Get $get) => DigitalInventory::query()
                                ->where('product_id', OrderItem::find($get('order_item_id'))?->product_id)
                                ->where('status', InventoryStatus::Available->value)
                                ->pluck('code_mask', 'id'))
                            ->searchable(),
                        Forms\Components\TextInput::make('new_plain_code')
                            ->label(__('admin.fields.new_plain_code'))
                            ->password()
                            ->revealable(),
                        Forms\Components\TextInput::make('comment')->label(__('admin.fields.comment'))->maxLength(255),
                    ])
                    ->action(function (Order $record, array $data) {
                        $item = OrderItem::query()->where('order_id', $record->id)->findOrFail($data['order_item_id']);
                        $existing = ! empty($data['existing_inventory_id'])
                            ? DigitalInventory::query()->find($data['existing_inventory_id'])
                            : null;

                        app(DigitalDeliveryService::class)->manualDeliverItem(
                            item: $item,
                            existingInventory: $existing,
                            newPlainCode: $data['new_plain_code'] ?? null,
                            admin: auth()->user(),
                            comment: $data['comment'] ?? null,
                        );

                        Notification::make()->title(__('admin.actions.digital_item_delivered'))->success()->send();
                    }),
                Tables\Actions\Action::make('transition_status')
                    ->label(__('admin.actions.transition_status'))
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (Order $record): bool => (auth()->user()?->can('update', $record) ?? false)
                        && app(OrderStateMachine::class)->allowedTargets($record->status) !== [])
                    ->form(fn (Order $record) => [
                        Forms\Components\Select::make('to_status')
                            ->label(__('admin.fields.next_status'))
                            ->options(collect(app(OrderStateMachine::class)->allowedTargets($record->status))
                                ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()]))
                            ->required(),
                        Forms\Components\Textarea::make('comment')->label(__('admin.fields.comment'))->rows(2),
                    ])
                    ->action(function (Order $record, array $data) {
                        app(OrderService::class)->transitionStatus(
                            order: $record,
                            toStatus: OrderStatus::from($data['to_status']),
                            comment: $data['comment'] ?? null,
                            actor: auth()->user(),
                        );
                        Notification::make()->title(__('admin.actions.order_status_updated'))->success()->send();
                    }),
                Tables\Actions\Action::make('sync_payment')
                    ->label(__('admin.actions.sync_fkwallet'))
                    ->icon('heroicon-o-banknotes')
                    ->visible(fn (Order $record): bool => (auth()->user()?->can('update', $record) ?? false)
                        && $record->payments()->exists())
                    ->action(function (Order $record) {
                        $payment = $record->payments()->latest('id')->firstOrFail();
                        try {
                            $res = app(PaymentGatewayManager::class)->syncPaymentStatus($payment);
                            Notification::make()->title(__('admin.actions.gateway_status', ['status' => $res->status->label()]))->info()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\Action::make('resend_notification')
                    ->label(__('admin.actions.resend_email'))
                    ->icon('heroicon-o-envelope')
                    ->visible(fn (Order $record): bool => auth()->user()?->can('resendNotifications', $record) ?? false)
                    ->action(function (Order $record) {
                        $log = NotificationLog::query()
                            ->where('order_id', $record->id)
                            ->where('channel', 'email')
                            ->latest('id')
                            ->first();

                        if ($log) {
                            app(NotificationService::class)->resend($log);
                        } else {
                            app(NotificationService::class)->notifyOrderCreated($record);
                        }

                        Notification::make()->title(__('admin.actions.notification_dispatched'))->success()->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            OrderItemsRelationManager::class,
            StatusHistoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Enums\InventoryStatus;
use App\Filament\Resources\DigitalInventoryResource\Pages;
use App\Models\DigitalInventory;
use App\Models\Product;
use App\Models\SupplierPurchase;
use App\Services\Audit\AuditLogService;
use App\Services\Inventory\DigitalInventoryService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DigitalInventoryResource extends Resource
{
    protected static ?string $model = DigitalInventory::class;
    protected static ?string $navigationIcon = 'heroicon-o-key';
    protected static ?string $navigationGroup = 'Operations';
    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('product.sku')->label('SKU')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('code_mask')->label('Masked Code')->fontFamily('mono')->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (InventoryStatus $state) => $state->label())
                    ->color(fn (InventoryStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('orderItem.order.order_number')->label('Order')->searchable(),
                Tables\Columns\TextColumn::make('delivered_at')->dateTime()->sortable(),
                Tables\Columns\IconColumn::make('is_demo')->boolean()->label('Demo'),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('product_id')->relationship('product', 'sku')->label('Product'),
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(InventoryStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\TernaryFilter::make('is_demo'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('bulk_import')
                    ->label('Import Codes')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn () => auth()->user()?->can('create', DigitalInventory::class) ?? false)
                    ->form([
                        Forms\Components\Select::make('product_id')
                            ->label('Product')
                            ->options(fn () => Product::query()->pluck('sku', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('supplier_purchase_id')
                            ->label('Supplier Purchase (optional)')
                            ->options(fn () => SupplierPurchase::query()->pluck('reference_number', 'id'))
                            ->searchable(),
                        Forms\Components\Textarea::make('codes')
                            ->label('Digital Codes (one per line)')
                            ->rows(6)
                            ->required(),
                        Forms\Components\Toggle::make('is_demo')->default(false),
                    ])
                    ->action(function (array $data) {
                        $product = Product::query()->findOrFail($data['product_id']);
                        $purchase = ! empty($data['supplier_purchase_id'])
                            ? SupplierPurchase::query()->find($data['supplier_purchase_id'])
                            : null;
                        $lines = preg_split('/\r\n|\r|\n/', (string) $data['codes']) ?: [];

                        $res = app(DigitalInventoryService::class)->importCodes(
                            product: $product,
                            codes: $lines,
                            purchase: $purchase,
                            isDemo: (bool) ($data['is_demo'] ?? false),
                            actor: auth()->user(),
                        );

                        Notification::make()
                            ->title("Imported {$res['imported']} codes ({$res['duplicates']} duplicates skipped)")
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('reveal_code')
                    ->label('Reveal')
                    ->icon('heroicon-o-eye')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (DigitalInventory $record): bool => auth()->user()?->can('revealCode', $record) ?? false)
                    ->action(function (DigitalInventory $record) {
                        $plain = app(DigitalInventoryService::class)->revealCode(
                            $record,
                            auth()->user(),
                            'filament_admin_reveal'
                        );

                        Notification::make()
                            ->title("Code #{$record->id} ({$record->product?->sku})")
                            ->body($plain)
                            ->persistent()
                            ->warning()
                            ->send();
                    }),
                Tables\Actions\Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (DigitalInventory $record): bool => $record->status === InventoryStatus::Available
                        && (auth()->user()?->can('update', $record) ?? false))
                    ->action(function (DigitalInventory $record) {
                        $record->update(['status' => InventoryStatus::Revoked]);
                        app(AuditLogService::class)->log(
                            action: 'digital_inventory.revoked',
                            auditable: $record,
                            newValues: ['code_mask' => $record->code_mask],
                            actor: auth()->user(),
                        );
                        Notification::make()->title('Code revoked')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDigitalInventories::route('/'),
        ];
    }
}

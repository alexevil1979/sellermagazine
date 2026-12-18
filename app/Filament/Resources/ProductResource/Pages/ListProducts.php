<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Services\Catalog\FKWalletCatalogSyncService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Throwable;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncFkWalletCatalog')
                ->label('Sync FKWallet Catalog')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Synchronize FKWallet.io Catalog')
                ->modalDescription('Fetch live categories, logos, RUB/USD exchange rate, and products from FKWallet Online Products API using your configured markup.')
                ->visible(fn (): bool => auth()->user()?->hasPermission('products.update') ?? false)
                ->action(function (FKWalletCatalogSyncService $syncService): void {
                    try {
                        $summary = $syncService->sync();
                        Notification::make()
                            ->title('FKWallet catalog synchronized')
                            ->body("Categories: {$summary['categories_synced']} | Created: {$summary['products_created']} | Updated: {$summary['products_updated']} | Deactivated: {$summary['products_deactivated']} | Errors: {$summary['errors']}")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('FKWallet catalog sync failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}

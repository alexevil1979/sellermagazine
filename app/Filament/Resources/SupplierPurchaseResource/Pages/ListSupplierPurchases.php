<?php

namespace App\Filament\Resources\SupplierPurchaseResource\Pages;

use App\Filament\Resources\SupplierPurchaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSupplierPurchases extends ListRecords
{
    protected static string $resource = SupplierPurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}

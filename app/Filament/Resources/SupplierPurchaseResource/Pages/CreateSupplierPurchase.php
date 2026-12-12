<?php

namespace App\Filament\Resources\SupplierPurchaseResource\Pages;

use App\Filament\Resources\SupplierPurchaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplierPurchase extends CreateRecord
{
    protected static string $resource = SupplierPurchaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}

<?php

namespace App\Filament\Resources\VfScenarioResource\Pages;

use App\Filament\Resources\VfScenarioResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewVfScenario extends ViewRecord
{
    protected static string $resource = VfScenarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}

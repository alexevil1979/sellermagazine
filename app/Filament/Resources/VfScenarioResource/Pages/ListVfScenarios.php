<?php

namespace App\Filament\Resources\VfScenarioResource\Pages;

use App\Filament\Resources\VfScenarioResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVfScenarios extends ListRecords
{
    protected static string $resource = VfScenarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

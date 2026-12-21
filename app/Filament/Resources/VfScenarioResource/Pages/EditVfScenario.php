<?php

namespace App\Filament\Resources\VfScenarioResource\Pages;

use App\Filament\Resources\VfScenarioResource;
use App\Services\VideoFactory\ScenarioVariantService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVfScenario extends EditRecord
{
    protected static string $resource = VfScenarioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(ScenarioVariantService::class)->rescore($this->record);
    }
}

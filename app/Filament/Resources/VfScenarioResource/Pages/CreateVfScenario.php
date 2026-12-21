<?php

namespace App\Filament\Resources\VfScenarioResource\Pages;

use App\Filament\Resources\VfScenarioResource;
use App\Services\VideoFactory\ScenarioVariantService;
use Filament\Resources\Pages\CreateRecord;

class CreateVfScenario extends CreateRecord
{
    protected static string $resource = VfScenarioResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        app(ScenarioVariantService::class)->rescore($this->record);
    }
}

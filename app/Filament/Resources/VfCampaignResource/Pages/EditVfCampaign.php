<?php

namespace App\Filament\Resources\VfCampaignResource\Pages;

use App\Filament\Resources\VfCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVfCampaign extends EditRecord
{
    protected static string $resource = VfCampaignResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}

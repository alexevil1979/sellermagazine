<?php

namespace App\Filament\Resources\VfCampaignResource\Pages;

use App\Filament\Resources\VfCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVfCampaigns extends ListRecords
{
    protected static string $resource = VfCampaignResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}

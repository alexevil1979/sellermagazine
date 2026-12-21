<?php

namespace App\Filament\Resources\VfPublicationResource\Pages;

use App\Filament\Resources\VfPublicationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVfPublications extends ListRecords
{
    protected static string $resource = VfPublicationResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}

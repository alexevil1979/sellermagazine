<?php

namespace App\Filament\Resources\VfCharacterResource\Pages;

use App\Filament\Resources\VfCharacterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListVfCharacters extends ListRecords
{
    protected static string $resource = VfCharacterResource::class;
    protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; }
}

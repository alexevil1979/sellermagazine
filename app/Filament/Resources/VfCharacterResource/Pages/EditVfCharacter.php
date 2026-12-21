<?php

namespace App\Filament\Resources\VfCharacterResource\Pages;

use App\Filament\Resources\VfCharacterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVfCharacter extends EditRecord
{
    protected static string $resource = VfCharacterResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}

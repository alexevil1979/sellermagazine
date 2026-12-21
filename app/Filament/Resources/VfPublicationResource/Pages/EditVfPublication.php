<?php

namespace App\Filament\Resources\VfPublicationResource\Pages;

use App\Filament\Resources\VfPublicationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVfPublication extends EditRecord
{
    protected static string $resource = VfPublicationResource::class;
    protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; }
}

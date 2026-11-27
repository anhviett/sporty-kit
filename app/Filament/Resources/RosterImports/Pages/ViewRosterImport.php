<?php

namespace App\Filament\Resources\RosterImports\Pages;

use App\Filament\Resources\RosterImports\RosterImportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewRosterImport extends ViewRecord
{
    protected static string $resource = RosterImportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

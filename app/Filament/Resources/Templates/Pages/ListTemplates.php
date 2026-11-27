<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Imports\ImportSpreadsheetAction;
use App\Filament\Imports\TemplateImporter;
use App\Filament\Resources\Templates\TemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTemplates extends ListRecords
{
    protected static string $resource = TemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportSpreadsheetAction::make(TemplateImporter::class),
            CreateAction::make(),
        ];
    }
}

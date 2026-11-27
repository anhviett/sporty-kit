<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Imports\CustomerImporter;
use App\Filament\Imports\ImportSpreadsheetAction;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportSpreadsheetAction::make(CustomerImporter::class),
            CreateAction::make(),
        ];
    }
}

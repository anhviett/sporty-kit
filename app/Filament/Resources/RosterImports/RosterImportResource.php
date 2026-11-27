<?php

namespace App\Filament\Resources\RosterImports;

use App\Filament\Resources\RosterImports\Pages\ListRosterImports;
use App\Filament\Resources\RosterImports\Pages\ViewRosterImport;
use App\Filament\Resources\RosterImports\Schemas\RosterImportInfolist;
use App\Filament\Resources\RosterImports\Tables\RosterImportsTable;
use App\Models\RosterImport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class RosterImportResource extends Resource
{
    protected static ?string $model = RosterImport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'lượt nhập danh sách';

    protected static ?string $pluralModelLabel = 'Lượt nhập danh sách';

    public static function infolist(Schema $schema): Schema
    {
        return RosterImportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RosterImportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRosterImports::route('/'),
            'view' => ViewRosterImport::route('/{record}'),
        ];
    }
}

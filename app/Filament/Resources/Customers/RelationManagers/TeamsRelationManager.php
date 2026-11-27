<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Resources\Teams\Schemas\TeamForm;
use App\Filament\Resources\Teams\TeamResource;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeamsRelationManager extends RelationManager
{
    protected static string $relationship = 'teams';

    protected static ?string $title = 'Các đội';

    protected static ?string $modelLabel = 'đội';

    public function form(Schema $schema): Schema
    {
        return $schema->components(TeamForm::fields());
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn ($query) => $query->withCount('orders'))
            ->columns([
                ImageColumn::make('logo_path')
                    ->label('Logo')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Tên đội'),
                TextColumn::make('orders_count')
                    ->label('Số đơn'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->recordUrl(fn ($record): string => TeamResource::getUrl('edit', ['record' => $record]));
    }
}

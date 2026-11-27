<?php

namespace App\Filament\Resources\Sports\RelationManagers;

use App\Models\Sport;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/** Bảng giá bậc thang: giá mỗi bộ theo gói và tổng số bộ của đơn. */
class PriceTiersRelationManager extends RelationManager
{
    protected static string $relationship = 'priceTiers';

    protected static ?string $title = 'Bảng giá';

    protected static ?string $modelLabel = 'bậc giá';

    /** @return array<string, string> */
    private function bundleOptions(): array
    {
        $sport = $this->getOwnerRecord();

        return $sport instanceof Sport ? $sport->bundles() : [];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bundle')
                    ->label('Gói')
                    ->options($this->bundleOptions())
                    ->required(),
                TextInput::make('min_qty')
                    ->label('Từ số bộ')
                    ->helperText('Tính theo tổng số bộ của cả đơn.')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                            ->where('sport_id', $this->getOwnerRecord()->getKey())
                            ->where('bundle', $get('bundle')),
                    ),
                TextInput::make('unit_price')
                    ->label('Giá mỗi bộ')
                    ->helperText('Để trống thì trang khách hiện "[giá]".')
                    ->numeric()
                    ->minValue(0)
                    ->suffix('đ'),
            ]);
    }

    public function table(Table $table): Table
    {
        $bundles = $this->bundleOptions();

        return $table
            ->recordTitleAttribute('bundle')
            ->defaultSort(fn ($query) => $query->orderBy('bundle')->orderBy('min_qty'))
            ->columns([
                TextColumn::make('bundle')
                    ->label('Gói')
                    ->formatStateUsing(fn (string $state): string => $bundles[$state] ?? $state),
                TextColumn::make('min_qty')
                    ->label('Từ số bộ')
                    ->prefix('≥ '),
                TextColumn::make('unit_price')
                    ->label('Giá mỗi bộ')
                    ->money('VND', locale: 'vi')
                    ->placeholder('Chưa có giá'),
            ])
            ->filters([
                SelectFilter::make('bundle')
                    ->label('Gói')
                    ->options($bundles),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

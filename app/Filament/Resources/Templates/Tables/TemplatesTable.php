<?php

namespace App\Filament\Resources\Templates\Tables;

use App\Filament\Resources\Templates\Schemas\TemplateForm;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Ảnh')
                    ->disk('public')
                    ->square(),
                TextColumn::make('name')
                    ->label('Tên mẫu')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sport.name')
                    ->label('Môn')
                    ->badge()
                    ->sortable(),
                ColorColumn::make('color')
                    ->label('Màu'),
                TextColumn::make('color_group')
                    ->label('Nhóm màu')
                    ->formatStateUsing(fn (?string $state): string => TemplateForm::COLOR_GROUPS[$state] ?? '—'),
                ToggleColumn::make('is_active')
                    ->label('Đang bán'),
                TextColumn::make('updated_at')
                    ->label('Cập nhật')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('sport')
                    ->label('Môn')
                    ->relationship('sport', 'name'),
                SelectFilter::make('color_group')
                    ->label('Nhóm màu')
                    ->options(TemplateForm::COLOR_GROUPS),
                TernaryFilter::make('is_active')
                    ->label('Đang bán'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

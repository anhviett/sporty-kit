<?php

namespace App\Filament\Resources\Templates\Tables;

use App\Enums\ColorGroup;
use App\Models\Template;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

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
                TextColumn::make('color_groups')
                    ->label('Nhóm màu')
                    ->state(fn (Template $record): ?HtmlString => filled($record->color_groups)
                        ? new HtmlString(collect($record->color_groups)
                            ->map(fn (string $value): string => self::colorDot($value, ColorGroup::tryFrom($value)?->label() ?? $value))
                            ->implode(''))
                        : null)
                    ->placeholder('—'),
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
                SelectFilter::make('color_groups')
                    ->label('Nhóm màu')
                    ->options(ColorGroup::class)
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $group): Builder => $query->whereJsonContains('color_groups', $group),
                    )),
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

    /**
     * Chấm tròn tô bằng tên màu CSS, rê chuột vào hiện tên tiếng Việt.
     */
    private static function colorDot(string $color, string $label): string
    {
        return '<span title="'.e($label).'" style="display:inline-block;width:1.5rem;height:1.5rem;margin-right:0.25rem;'
            .'border-radius:9999px;border:1px solid #888;background:'.e($color).'"></span>';
    }
}

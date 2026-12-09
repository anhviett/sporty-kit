<?php

namespace App\Filament\Resources\Sports\Pages;

use App\Filament\Resources\Sports\SportResource;
use App\Models\Sport;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSport extends EditRecord
{
    protected static string $resource = SportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Giống bảng danh sách: môn đã có mẫu / đơn thì nút xoá mờ đi kèm lý do.
            DeleteAction::make()
                ->disabled(fn (Sport $record): bool => filled($record->deletionBlocker()))
                ->tooltip(fn (Sport $record): ?string => $record->deletionBlocker()),
        ];
    }
}

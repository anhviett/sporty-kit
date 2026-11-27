<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Models\Order;
use App\Services\RosterParser;
use App\Services\RosterWriter;
use App\Services\SpreadsheetReader;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Nhập danh sách in từ file Excel/CSV thay cho đội trưởng (tab "Danh sách in" của đơn).
 * Thay toàn bộ danh sách hiện có, file gốc được giữ trong roster_imports.
 */
class ImportRosterAction
{
    public static function make(): Action
    {
        return Action::make('importRoster')
            ->label('Nhập Excel')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (RelationManager $livewire): bool => Gate::allows('update', $livewire->getOwnerRecord()))
            ->modalHeading('Nhập danh sách in từ Excel')
            ->modalDescription('Cột đọc được: Tên in, Số áo, Size, Chiều cao, Cân nặng, Vị trí, Giới tính. Danh sách hiện tại của đơn sẽ bị thay toàn bộ.')
            ->modalSubmitActionLabel('Nhập và thay danh sách')
            ->schema([
                FileUpload::make('file')
                    ->label('File .xlsx hoặc .csv')
                    ->disk('local')
                    ->directory('roster-imports')
                    ->acceptedFileTypes(SpreadsheetReader::MIME_TYPES)
                    ->maxSize(5120)
                    ->required(),
            ])
            ->action(function (array $data, RelationManager $livewire, Action $action): void {
                /** @var Order $order */
                $order = $livewire->getOwnerRecord();
                $path = (string) $data['file'];

                $rows = app(RosterParser::class)->parseSpreadsheet(
                    Storage::disk('local')->path($path),
                    pathinfo($path, PATHINFO_EXTENSION),
                    $order->sport,
                );

                if ($rows === []) {
                    Notification::make()
                        ->title('Không đọc được dòng nào trong file')
                        ->body('Kiểm tra lại sheet đầu tiên và dòng tiêu đề.')
                        ->danger()
                        ->send();

                    $action->halt();
                }

                app(RosterWriter::class)->replace($order, $rows, [
                    'source' => 'excel',
                    'parser' => 'sheet',
                    'file_path' => $path,
                ]);

                $flagged = count(array_filter($rows, fn (array $row): bool => $row['flag'] !== null));

                Notification::make()
                    ->title('Đã nhập '.count($rows).' người')
                    ->body($flagged > 0 ? $flagged.' dòng cần soát lại (lọc theo cột "Cờ").' : null)
                    ->success()
                    ->send();
            });
    }
}

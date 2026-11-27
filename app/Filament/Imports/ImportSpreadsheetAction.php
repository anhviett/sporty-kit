<?php

namespace App\Filament\Imports;

use App\Services\SpreadsheetReader;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Nút "Nhập Excel" cho trang danh sách danh mục, kèm nút tải file mẫu trong hộp thoại.
 */
class ImportSpreadsheetAction
{
    /** Số dòng lỗi hiện trong thông báo, phần còn lại chỉ đếm. */
    private const int SHOWN_FAILURES = 8;

    /**
     * @param  class-string<SpreadsheetImporter>  $importer
     */
    public static function make(string $importer): Action
    {
        $columns = collect($importer::columns())
            ->map(fn (array $column): string => $column['label'].(($column['required'] ?? false) ? ' (bắt buộc)' : ''))
            ->join(', ');

        return Action::make('importSpreadsheet')
            ->label('Nhập Excel')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('create', $importer::model()))
            ->modalHeading('Nhập '.$importer::label().' từ Excel')
            ->modalDescription('Dòng đầu là tiêu đề cột: '.$columns.'. Dòng lỗi được bỏ qua, các dòng khác vẫn được nhập.')
            ->modalSubmitActionLabel('Nhập')
            ->extraModalFooterActions([
                Action::make('downloadSample')
                    ->label('Tải file mẫu')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (): BinaryFileResponse => self::sampleResponse($importer)),
            ])
            ->schema([
                FileUpload::make('file')
                    ->label('File .xlsx hoặc .csv')
                    ->disk('local')
                    ->directory('catalog-imports')
                    ->acceptedFileTypes(SpreadsheetReader::MIME_TYPES)
                    ->maxSize(5120)
                    ->required(),
            ])
            ->action(function (array $data) use ($importer): void {
                $path = (string) $data['file'];

                try {
                    $result = app($importer)->import(Storage::disk('local')->path($path), pathinfo($path, PATHINFO_EXTENSION));
                } finally {
                    Storage::disk('local')->delete($path);
                }

                self::notify($importer::label(), $result);
            });
    }

    /**
     * @param  array{created: int, updated: int, failures: list<string>}  $result
     */
    private static function notify(string $label, array $result): void
    {
        $failures = $result['failures'];
        $imported = $result['created'] + $result['updated'];

        $body = collect([
            $result['created'] > 0 ? 'Thêm mới '.$result['created'].'.' : null,
            $result['updated'] > 0 ? 'Cập nhật '.$result['updated'].'.' : null,
            ...array_slice($failures, 0, self::SHOWN_FAILURES),
            count($failures) > self::SHOWN_FAILURES ? 'Và '.(count($failures) - self::SHOWN_FAILURES).' dòng lỗi khác.' : null,
        ])->filter()->map(fn (string $line): string => e($line))->join('<br>');

        $notification = Notification::make()
            ->title($failures === [] ? 'Đã nhập '.$imported.' '.$label : 'Đã nhập '.$imported.' '.$label.', '.count($failures).' dòng lỗi')
            ->body($body !== '' ? Str::of($body)->toHtmlString() : null);

        match (true) {
            $failures === [] => $notification->success(),
            $imported > 0 => $notification->warning()->persistent(),
            default => $notification->danger()->persistent(),
        };

        $notification->send();
    }

    /**
     * @param  class-string<SpreadsheetImporter>  $importer
     */
    private static function sampleResponse(string $importer): BinaryFileResponse
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'sample');
        $importer::writeSample($path);

        return response()
            ->download($path, 'mau-nhap-'.Str::slug($importer::label()).'.xlsx')
            ->deleteFileAfterSend();
    }
}

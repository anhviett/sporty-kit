<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Models\Order;
use App\Services\PrintSheetBuilder;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tải file PDF in cho xưởng: tổng hợp theo size, bản in tên và số đúng kích thước thật.
 * Chỉ hiện khi đơn đã chốt danh sách.
 */
class ExportPrintSheetAction
{
    public static function make(): Action
    {
        return Action::make('exportPrintSheet')
            ->label('Xuất PDF in')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->authorize('view')
            ->visible(fn (Order $record): bool => $record->roster_locked_at !== null)
            ->action(function (Order $record, PrintSheetBuilder $builder): StreamedResponse {
                $pdf = $builder->build($record);

                return response()->streamDownload(
                    function () use ($pdf): void {
                        echo $pdf->output();
                    },
                    $builder->filename($record),
                    ['Content-Type' => 'application/pdf'],
                );
            });
    }
}

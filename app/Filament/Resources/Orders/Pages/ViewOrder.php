<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\ChangeOrderStatusAction;
use App\Filament\Resources\Orders\Actions\ExportPrintSheetAction;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        return $record instanceof Order ? 'Đơn '.$record->code : parent::getTitle();
    }

    protected function getHeaderActions(): array
    {
        return [
            ChangeOrderStatusAction::make(),
            ExportPrintSheetAction::make(),
            Action::make('track')
                ->label('Trang theo dõi')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Order $record): string => route('orders.track', $record->track_token), shouldOpenInNewTab: true),
            EditAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * Đơn tạo hộ khách (mẫu đã chốt ngoài web) cần dòng áo chính để đội trưởng nhập danh sách qua link.
     */
    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof Order) {
            $record->ensureMainItem();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

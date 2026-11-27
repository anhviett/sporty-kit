<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /** Tab theo giai đoạn xử lý, kèm số đơn từng tab. */
    public function getTabs(): array
    {
        $stages = [
            'Chờ cọc' => [OrderStatus::RosterLocked],
            'Đang làm' => [OrderStatus::Deposited, OrderStatus::Producing, OrderStatus::Qc],
            'Đang giao' => [OrderStatus::Shipping],
            'Đang tạo' => [OrderStatus::Draft],
            'Hoàn tất' => [OrderStatus::Done],
            'Đã huỷ' => [OrderStatus::Cancelled],
        ];

        $counts = OrderResource::getEloquentQuery()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tabs = ['all' => Tab::make('Tất cả')];

        foreach ($stages as $label => $statuses) {
            $values = array_map(fn (OrderStatus $status): string => $status->value, $statuses);

            $tabs[str($label)->slug()->toString()] = Tab::make($label)
                ->badge($counts->only($values)->sum() ?: null)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', $values));
        }

        return $tabs;
    }
}

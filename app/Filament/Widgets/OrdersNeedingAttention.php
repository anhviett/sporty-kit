<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/** Đơn đang chạy, sắp xếp theo hẹn giao gần nhất để xưởng ưu tiên. */
class OrdersNeedingAttention extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Đơn đang chạy (hẹn giao gần nhất trước)';

    public static function canView(): bool
    {
        return Auth::user()?->can('viewAny', Order::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Order::query()
                ->with('team')
                ->whereIn('status', [OrderStatus::RosterLocked, OrderStatus::Deposited, OrderStatus::Producing, OrderStatus::Qc, OrderStatus::Shipping])
                ->orderByRaw('due_date is null')
                ->orderBy('due_date'))
            ->paginated([10])
            ->columns([
                TextColumn::make('code')->label('Mã đơn')->weight(FontWeight::Bold),
                TextColumn::make('team.name')->label('Đội'),
                TextColumn::make('status')->label('Trạng thái')->badge(),
                TextColumn::make('qty')->label('Số bộ'),
                TextColumn::make('due_date')
                    ->label('Hẹn giao')
                    ->date('d/m/Y')
                    ->color(fn (Order $record): ?string => $record->due_date?->lt(today()) ? 'danger' : null)
                    ->placeholder('Chưa hẹn'),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]));
    }
}

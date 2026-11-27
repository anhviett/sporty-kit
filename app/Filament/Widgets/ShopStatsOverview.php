<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class ShopStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return Auth::user()?->can('viewAny', Order::class) ?? false;
    }

    protected function getStats(): array
    {
        $inProduction = Order::query()
            ->whereIn('status', [OrderStatus::Deposited, OrderStatus::Producing, OrderStatus::Qc])
            ->count();

        $overdue = Order::query()
            ->whereDate('due_date', '<', today())
            ->whereNotIn('status', [OrderStatus::Done, OrderStatus::Cancelled])
            ->count();

        $receivedThisMonth = (int) Payment::query()
            ->where('status', PaymentStatus::Confirmed)
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $pendingPayments = Payment::query()
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Mismatch])
            ->count();

        return [
            Stat::make('Đơn mới 7 ngày', Order::query()->where('created_at', '>=', now()->subDays(7))->count())
                ->description('Hôm nay: '.Order::query()->whereDate('created_at', today())->count())
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->chart($this->ordersPerDay())
                ->color('primary')
                ->url(OrderResource::getUrl('index')),
            Stat::make('Chờ cọc', Order::query()->where('status', OrderStatus::RosterLocked)->count())
                ->description('Đã chốt danh sách, chưa cọc')
                ->color('info')
                ->url(OrderResource::getUrl('index', ['tab' => 'cho-coc'])),
            Stat::make('Đang sản xuất', $inProduction)
                ->description($overdue > 0 ? $overdue.' đơn trễ hẹn giao' : 'Không có đơn trễ hẹn')
                ->descriptionIcon($overdue > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($overdue > 0 ? 'danger' : 'success')
                ->url(OrderResource::getUrl('index', ['tab' => 'dang-lam'])),
            Stat::make('Đã nhận tháng này', number_format($receivedThisMonth, 0, ',', '.').'đ')
                ->description($pendingPayments > 0 ? $pendingPayments.' khoản chờ xác nhận' : 'Không có khoản chờ')
                ->color($pendingPayments > 0 ? 'warning' : 'success')
                ->url(PaymentResource::getUrl('index')),
        ];
    }

    /** @return array<float> Số đơn mỗi ngày trong 7 ngày gần nhất (chart() nhận số thực). */
    private function ordersPerDay(): array
    {
        $counts = Order::query()
            ->where('created_at', '>=', today()->subDays(6))
            ->get(['created_at'])
            ->countBy(fn (Order $order): string => $order->created_at->toDateString());

        return collect(range(6, 0))
            ->map(fn (int $daysAgo): float => (float) $counts->get(today()->subDays($daysAgo)->toDateString(), 0))
            ->all();
    }
}

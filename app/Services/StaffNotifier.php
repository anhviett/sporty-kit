<?php

namespace App\Services;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Gửi thông báo vào chuông thông báo của trang quản trị cho mọi nhân viên được xem đơn.
 */
class StaffNotifier
{
    public function orderUpdate(Order $order, string $title, ?string $body = null): void
    {
        $recipients = User::query()
            ->has('roles')
            ->get()
            ->filter(fn (User $user): bool => $user->can('view', $order));

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::make()
            ->title($title)
            ->body($body)
            ->icon('heroicon-o-shopping-bag')
            ->actions([
                Action::make('view')
                    ->label('Xem đơn')
                    ->url(OrderResource::getUrl('view', ['record' => $order], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);
    }
}

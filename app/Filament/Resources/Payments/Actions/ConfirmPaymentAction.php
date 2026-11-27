<?php

namespace App\Filament\Resources\Payments\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Đánh dấu khoản chuyển khoản là đã nhận tiền. Đủ cọc thì đơn tự chuyển sang "Đã cọc" (Payment::booted). */
class ConfirmPaymentAction
{
    public static function make(): Action
    {
        return Action::make('confirm')
            ->label('Xác nhận đã nhận')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->authorize('confirm')
            ->visible(fn (Payment $record): bool => $record->status !== PaymentStatus::Confirmed)
            ->requiresConfirmation()
            ->modalDescription(fn (Payment $record): string => 'Ghi nhận đã nhận '.number_format($record->amount, 0, ',', '.').'đ'.($record->order ? ' cho đơn '.$record->order->code : '').'.')
            ->action(function (Payment $record): void {
                $record->update([
                    'status' => PaymentStatus::Confirmed,
                    'paid_at' => $record->paid_at ?? now(),
                ]);

                $order = $record->order?->fresh();

                Notification::make()
                    ->title('Đã xác nhận thanh toán')
                    ->body($order?->status === OrderStatus::Deposited ? 'Đơn '.$order->code.' đã đủ cọc, chuyển sang "Đã cọc".' : null)
                    ->success()
                    ->send();
            });
    }
}

<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Trang "Tìm lại đơn": đội trưởng chỉ nhớ số điện thoại hoặc mã đơn thì link quản lý được gửi về email đã để lại,
 * không mở thẳng trang (mã đơn tăng dần nên ai cũng đoán được).
 */
class OrderManageLinks extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Collection<int, Order>  $orders
     */
    public function __construct(public Collection $orders) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $orders = $this->orders->loadMissing('team');

        return (new MailMessage)
            ->subject($orders->count() === 1 ? 'Link quản lý đơn '.$orders->first()?->code : 'Link quản lý các đơn của bạn')
            ->view('mail.order-links', [
                'shopName' => config('shop.name'),
                'captain' => $orders->first()?->captain_name,
                'orders' => $orders->map(fn (Order $order): array => [
                    'code' => $order->code,
                    'team' => $order->team->name,
                    'status' => $order->status->label(),
                    'manageUrl' => route('orders.manage', $order->manage_token),
                ])->all(),
                'zaloPhone' => config('shop.zalo_phone'),
            ]);
    }
}

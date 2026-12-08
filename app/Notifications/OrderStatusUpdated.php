<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email báo đội trưởng khi đơn đổi trạng thái (shop đổi trong trang quản trị hoặc đơn tự sang "Đã cọc").
 * Gửi qua hàng đợi để trang quản trị không phải chờ máy chủ mail.
 */
class OrderStatusUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public ?string $note = null) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('team');
        $status = $order->status;

        return (new MailMessage)
            ->subject('Đơn '.$order->code.' · '.$status->label())
            ->view('mail.order-status', [
                'shopName' => config('shop.name'),
                'captain' => $order->captain_name,
                'team' => $order->team->name,
                'code' => $order->code,
                'status' => $status->label(),
                'headline' => $this->headline($status),
                'note' => $this->note,
                'trackUrl' => route('orders.track', $order->track_token),
                'manageUrl' => route('orders.manage', $order->manage_token),
                'zaloPhone' => config('shop.zalo_phone'),
            ]);
    }

    /** Một câu giải thích trạng thái mới theo cách đội trưởng dễ hiểu. */
    private function headline(OrderStatus $status): string
    {
        return match ($status) {
            OrderStatus::Draft => 'Đơn đã mở lại để sửa danh sách.',
            OrderStatus::RosterLocked => 'Danh sách đã chốt. Đơn đang chờ chuyển cọc.',
            OrderStatus::Deposited => 'Shop đã nhận đủ cọc. Đơn sẽ sớm được đưa vào sản xuất.',
            OrderStatus::Producing => 'Xưởng đang in và may áo của đội.',
            OrderStatus::Qc => 'Áo đã may xong, shop đang kiểm từng chiếc.',
            OrderStatus::Shipping => 'Áo đang trên đường giao tới đội.',
            OrderStatus::Done => 'Đơn đã hoàn tất. Cảm ơn đội đã đặt áo!',
            OrderStatus::Cancelled => 'Đơn đã huỷ. Có thắc mắc thì nhắn shop nhé.',
        };
    }
}

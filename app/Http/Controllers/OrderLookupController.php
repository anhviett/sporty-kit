<?php

namespace App\Http\Controllers;

use App\Http\Requests\LookupOrderRequest;
use App\Models\Order;
use App\Notifications\OrderManageLinks;
use App\Services\StaffNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Trang "Tìm lại đơn" (/find-order): đội trưởng mất link /q nhập số điện thoại và/hoặc mã đơn.
 *
 * - Nhập cả hai và khớp: mở thẳng trang quản lý.
 * - Chỉ nhập một trong hai: gửi link quản lý về email đội trưởng đã để lại, không mở thẳng
 *   (mã đơn tăng dần nên dễ đoán, số điện thoại thì người khác cũng có thể biết).
 *
 * Số lần thử bị giới hạn (throttle:orders.lookup) và mỗi lần lấy lại link đều báo cho nhân viên.
 */
class OrderLookupController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Orders/Lookup', [
            'sentTo' => session('lookupSentTo'),
        ]);
    }

    public function store(LookupOrderRequest $request, StaffNotifier $notifier): RedirectResponse
    {
        $code = $request->string('code')->trim()->toString();
        $phone = $request->string('phone')->trim()->toString();

        if ($code === '' || $phone === '') {
            return $this->emailLinks($code, $phone, $notifier);
        }

        $order = self::findOrder($code);

        if ($order === null || self::normalizePhone((string) $order->phone) !== self::normalizePhone($request->string('phone')->toString())) {
            throw ValidationException::withMessages([
                'code' => 'Không có đơn nào khớp số điện thoại và mã đơn này. Kiểm tra lại, hoặc nhắn shop qua Zalo.',
            ]);
        }

        $notifier->orderUpdate($order, 'Đội trưởng vừa lấy lại link đơn '.$order->code, 'Mở bằng số điện thoại và mã đơn ở trang Tìm lại đơn.');

        return to_route('orders.manage', $order->manage_token);
    }

    /**
     * Chỉ có số điện thoại hoặc chỉ có mã đơn: gửi link của các đơn khớp (và có email) về email đó.
     */
    private function emailLinks(string $code, string $phone, StaffNotifier $notifier): RedirectResponse
    {
        $phone = self::normalizePhone($phone);

        $orders = $code !== ''
            ? Collection::make([self::findOrder($code)])->filter()
            : Order::query()->whereNotNull('email')->whereNotNull('phone')->latest()->get()
                ->filter(fn (Order $order): bool => self::normalizePhone((string) $order->phone) === $phone);

        $orders = $orders->filter(fn (Order $order): bool => filled($order->email))->values();

        if ($orders->isEmpty()) {
            throw ValidationException::withMessages([
                $code !== '' ? 'code' : 'phone' => 'Không tìm thấy đơn nào có email để gửi link. Nhập cả số điện thoại lẫn mã đơn để mở ngay, hoặc nhắn shop qua Zalo.',
            ]);
        }

        $orders->groupBy(fn (Order $order): string => mb_strtolower(trim((string) $order->email)))
            ->each(fn (Collection $group, string $email) => Notification::route('mail', $email)->notify(new OrderManageLinks($group)));

        $orders->each(fn (Order $order) => $notifier->orderUpdate($order, 'Đội trưởng yêu cầu gửi lại link đơn '.$order->code.' qua email', 'Từ trang Tìm lại đơn, chỉ nhập '.($code !== '' ? 'mã đơn' : 'số điện thoại').'.'));

        return to_route('orders.lookup')->with('lookupSentTo', $orders->pluck('email')->unique()->map(self::maskEmail(...))->implode(', '));
    }

    /**
     * doidaibang@gmail.com thành d********@gmail.com: đủ để đội trưởng nhận ra, không lộ email cho người lạ.
     */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', trim($email), 2), 2, '');

        return mb_substr($local, 0, 1).str_repeat('*', max(mb_strlen($local) - 1, 3)).'@'.$domain;
    }

    /**
     * DH0012, #0012, 0012, 12 đều ra đơn DH0012.
     */
    public static function findOrder(string $input): ?Order
    {
        $digits = ltrim((string) preg_replace('/\D/', '', $input), '0');

        if ($digits === '' || strlen($digits) > 9) {
            return null;
        }

        return Order::query()->where('code', 'DH'.str_pad($digits, 4, '0', STR_PAD_LEFT))->first();
    }

    /**
     * 0901 234 567, 0901.234.567, +84901234567 đều thành 0901234567.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '84') && strlen($digits) >= 11 ? '0'.substr($digits, 2) : $digits;
    }
}

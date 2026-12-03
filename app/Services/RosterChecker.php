<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderMember;
use Illuminate\Support\Str;

/**
 * Tính lại các lỗi chặn chốt đơn (thiếu size, thiếu số, trùng số) trên toàn bộ danh sách
 * sau mỗi lần thêm, sửa, xoá người. Giữ nguyên ghi chú cũ nếu lỗi vẫn như cũ,
 * và giữ các ghi chú thông tin (đã bỏ biệt danh, nhận ra thủ môn) khi dòng không còn lỗi.
 */
class RosterChecker
{
    /** Lỗi phải sửa trước khi chốt danh sách. */
    public const array BLOCKING_FLAGS = ['missing_size', 'missing_number', 'missing_name', 'duplicate_number'];

    public function refresh(Order $order): void
    {
        $sizes = $order->sport->setting('sizes', []);
        $numberRequired = (bool) $order->sport->setting('number.required', true);
        $nameRequired = $order->print_mode->requiresName();

        /** @var array<string, OrderMember> $firstByNumber */
        $firstByNumber = [];

        foreach ($order->members()->orderBy('id')->get() as $member) {
            [$flag, $note] = match (true) {
                blank($member->size) => ['missing_size', 'Thiếu size. Chọn size cho '.($member->print_name ?? 'người này').' để tiếp tục.'],
                is_array($sizes) && $sizes !== [] && ! in_array($member->size, $sizes, true) => ['missing_size', 'Size “'.$member->size.'” không có trong bảng size. Chọn lại size.'],
                blank($member->number) && $numberRequired => ['missing_number', 'Thiếu số áo.'],
                blank($member->print_name) && $nameRequired => ['missing_name', 'Thiếu tên in. Điền tên hoặc chọn kiểu “Chỉ in số”.'],
                filled($member->number) && isset($firstByNumber[$member->number]) => [
                    'duplicate_number',
                    'Trùng số '.$member->number.' với '.Str::title(Str::lower((string) $firstByNumber[$member->number]->print_name)).'. Đổi số của một người.',
                ],
                default => [null, null],
            };

            if (filled($member->number)) {
                $firstByNumber[$member->number] ??= $member;
            }

            if ($flag === $member->flag) {
                continue;
            }

            if ($flag !== null) {
                $member->update(['flag' => $flag, 'flag_note' => $note]);
            } elseif (in_array($member->flag, self::BLOCKING_FLAGS, true)) {
                $member->update(['flag' => null, 'flag_note' => null]);
            }
        }
    }
}

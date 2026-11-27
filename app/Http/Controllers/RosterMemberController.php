<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveMemberRequest;
use App\Models\Order;
use App\Models\OrderMember;
use App\Services\RosterChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Đội trưởng thêm, sửa, xoá từng dòng ngay ở trang soát lại (trước khi chốt).
 */
class RosterMemberController extends Controller
{
    /** Ghi chú thông tin tự động, bỏ đi khi đội trưởng đã tự sửa dòng đó. */
    private const array INFO_FLAGS = ['name_cleaned', 'role_detected'];

    public function __construct(private RosterChecker $checker) {}

    public function store(SaveMemberRequest $request, Order $order): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        DB::transaction(function () use ($request, $order): void {
            $order->members()->create([
                ...$request->validated(),
                'order_item_id' => $order->items()->where('kind', 'main')->value('id') ?? $order->items()->value('id'),
                'size_source' => $request->validated('size') ? 'captain' : null,
            ]);

            $this->checker->refresh($order);
        });

        return to_route('orders.review', $order->manage_token);
    }

    public function update(SaveMemberRequest $request, Order $order, OrderMember $member): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        DB::transaction(function () use ($request, $order, $member): void {
            $member->fill($request->validated());

            if ($member->isDirty('size')) {
                $member->size_source = $member->size ? 'captain' : null;
            }

            if (in_array($member->flag, self::INFO_FLAGS, true)) {
                $member->flag = null;
                $member->flag_note = null;
            }

            $member->save();
            $this->checker->refresh($order);
        });

        return to_route('orders.review', $order->manage_token);
    }

    public function destroy(Order $order, OrderMember $member): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        DB::transaction(function () use ($order, $member): void {
            $member->delete();
            $this->checker->refresh($order);
        });

        return to_route('orders.review', $order->manage_token);
    }
}

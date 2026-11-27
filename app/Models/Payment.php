<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'amount', 'transfer_content', 'status',
        'provider', 'provider_txn_id', 'paid_at', 'raw_payload',
    ];

    protected $casts = [
        'status' => PaymentStatus::class,
        'paid_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    /** Khoản đã xác nhận (admin bấm xác nhận, hoặc webhook ngân hàng sau này) thì kiểm tra đơn đã đủ cọc chưa. */
    protected static function booted(): void
    {
        static::saved(function (Payment $payment): void {
            if ($payment->status === PaymentStatus::Confirmed && $payment->order_id !== null) {
                $payment->order?->markDepositedIfPaid();
            }
        });
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}

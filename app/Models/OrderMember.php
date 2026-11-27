<?php

namespace App\Models;

use Database\Factories\OrderMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class OrderMember extends Model
{
    /** @use HasFactory<OrderMemberFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id', 'order_item_id', 'roster_import_id',
        'print_name', 'number', 'size', 'size_source', 'height_cm', 'weight_kg',
        'role', 'gender', 'bottom_type',
        'raw_text', 'confidence', 'flag', 'flag_note', 'filled_at',
    ];

    protected $casts = [
        'confidence' => 'float',
        'filled_at' => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /** @return BelongsTo<RosterImport, $this> */
    public function rosterImport(): BelongsTo
    {
        return $this->belongsTo(RosterImport::class);
    }

    public function isMissingSize(): bool
    {
        return $this->size === null || $this->size === '';
    }

    /** Sinh link riêng cho đúng người này (chỉ dùng khi còn thiếu trường). */
    public function issueFillToken(): string
    {
        if (! $this->fill_token) {
            $this->forceFill(['fill_token' => Str::random(40)])->save();
        }

        return $this->fill_token;
    }
}

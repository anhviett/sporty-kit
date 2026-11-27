<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id', 'kind', 'label', 'template_id', 'fabric_id', 'bundle',
        'primary_color', 'secondary_color', 'qty', 'unit_price', 'sort_order',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Template, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    /** @return BelongsTo<Fabric, $this> */
    public function fabric(): BelongsTo
    {
        return $this->belongsTo(Fabric::class);
    }

    /** @return HasMany<OrderMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(OrderMember::class);
    }
}

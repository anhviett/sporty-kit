<?php

namespace App\Models;

use Database\Factories\RosterImportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RosterImport extends Model
{
    /** @use HasFactory<RosterImportFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id', 'source', 'raw_text', 'file_path', 'parser', 'model',
        'tokens_used', 'status', 'parsed_json', 'avg_confidence',
    ];

    protected $casts = [
        'parsed_json' => 'array',
        'avg_confidence' => 'float',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<OrderMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(OrderMember::class);
    }
}

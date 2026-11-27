<?php

namespace App\Models;

use Database\Factories\PriceTierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class PriceTier extends Model
{
    /** @use HasFactory<PriceTierFactory> */
    use HasFactory;

    protected $fillable = ['sport_id', 'bundle', 'min_qty', 'unit_price'];

    /** @return BelongsTo<Sport, $this> */
    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    /**
     * Giá bộ thấp nhất của từng môn (bỏ qua bậc chưa có giá).
     *
     * @return Collection<int, int> sport_id => giá
     */
    public static function lowestPriceBySport(): Collection
    {
        return static::query()
            ->whereNotNull('unit_price')
            ->selectRaw('sport_id, min(unit_price) as lowest')
            ->groupBy('sport_id')
            ->pluck('lowest', 'sport_id')
            ->map(fn (mixed $price): int => (int) $price);
    }
}

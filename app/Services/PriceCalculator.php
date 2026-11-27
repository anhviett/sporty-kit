<?php

namespace App\Services;

use App\Models\Fabric;
use App\Models\PriceTier;
use App\Models\Sport;

/**
 * Tính giá mỗi bộ theo môn, gói (bundle), số lượng và loại vải.
 * Giá theo bậc số lượng tính trên TỔNG số bộ của cả đơn.
 */
class PriceCalculator
{
    /**
     * Giá mỗi bộ, null khi bậc giá hoặc giá vải chưa được nhập.
     */
    public function unitPrice(Sport $sport, string $bundle, int $quantity, ?Fabric $fabric = null): ?int
    {
        $tier = PriceTier::query()
            ->where('sport_id', $sport->id)
            ->where('bundle', $bundle)
            ->where('min_qty', '<=', max($quantity, 0))
            ->orderByDesc('min_qty')
            ->first()
            ?? PriceTier::query()
                ->where('sport_id', $sport->id)
                ->where('bundle', $bundle)
                ->orderBy('min_qty')
                ->first();

        if ($tier?->unit_price === null) {
            return null;
        }

        if ($fabric !== null && $fabric->extra_price === null) {
            return null;
        }

        return $tier->unit_price + ($fabric->extra_price ?? 0);
    }

    /**
     * Tiền cọc làm tròn đến nghìn đồng.
     */
    public function deposit(?int $total): ?int
    {
        if ($total === null) {
            return null;
        }

        return (int) (round($total * (float) config('shop.deposit_rate') / 1000) * 1000);
    }
}

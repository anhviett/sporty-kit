<?php

namespace App\Models;

use Database\Factories\SportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sport extends Model
{
    /** @use HasFactory<SportFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'config'];

    protected $casts = ['config' => 'array'];

    /** @return HasMany<Template, $this> */
    public function templates(): HasMany
    {
        return $this->hasMany(Template::class);
    }

    /** @return HasMany<PriceTier, $this> */
    public function priceTiers(): HasMany
    {
        return $this->hasMany(PriceTier::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Các gói bán của môn, vd ['shirt_shorts' => 'Áo + quần'].
     *
     * @return array<string, string>
     */
    public function bundles(): array
    {
        $bundles = $this->setting('bundles', []);

        return is_array($bundles) ? $bundles : [];
    }

    /**
     * Lý do chưa xoá được môn, null nếu xoá được. Mẫu và đơn khoá ngoại restrictOnDelete tới môn
     * (bảng giá thì xoá theo môn), nên còn mẫu hoặc đơn thì không xoá được.
     * Dùng templates_count / orders_count nếu query đã withCount, không thì đếm thêm.
     */
    public function deletionBlocker(): ?string
    {
        $usages = array_filter([
            'mẫu' => $this->templates_count ?? $this->templates()->count(),
            'đơn' => $this->orders_count ?? $this->orders()->count(),
        ]);

        if ($usages === []) {
            return null;
        }

        $summary = collect($usages)->map(fn (int $count, string $label): string => "{$count} {$label}")->join(' và ');

        return "Môn đã có {$summary} nên không xoá được.";
    }

    /** Đọc một khóa trong config, vd $sport->setting('number.required'). */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }
}

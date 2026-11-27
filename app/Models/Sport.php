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

    /** Đọc một khóa trong config, vd $sport->setting('number.required'). */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->config, $key, $default);
    }
}

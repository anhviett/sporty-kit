<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'phone', 'zalo'];

    protected static function booted(): void
    {
        static::creating(function (Customer $customer) {
            $customer->access_token ??= Str::random(40);
        });
    }

    /** @return HasMany<Team, $this> */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /** @return HasManyThrough<Order, Team, $this> */
    public function orders(): HasManyThrough
    {
        return $this->hasManyThrough(Order::class, Team::class);
    }
}

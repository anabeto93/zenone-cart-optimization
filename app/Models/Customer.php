<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'practice_name',
        'phone',
        'shipping_address',
        'shipping_city',
        'shipping_state',
        'shipping_zip',
    ];

    /**
     * @return HasMany<Cart, $this>
     */
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    /**
     * @return HasOne<Cart, $this>
     */
    public function activeCart(): HasOne
    {
        return $this->hasOne(Cart::class)->where('status', 'active')->latestOfMany();
    }

    /**
     * @return HasOne<CustomerOptimizationPreference, $this>
     */
    public function optimizationPreference(): HasOne
    {
        return $this->hasOne(CustomerOptimizationPreference::class);
    }

    /**
     * @return HasMany<CartOptimizationLog, $this>
     */
    public function optimizationLogs(): HasMany
    {
        return $this->hasMany(CartOptimizationLog::class);
    }
}

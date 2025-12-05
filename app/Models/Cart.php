<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    /** @use HasFactory<\Database\Factories\CartFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CHECKED_OUT = 'checked_out';

    public const STATUS_ABANDONED = 'abandoned';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'status',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * @return HasMany<CartOptimizationLog, $this>
     */
    public function optimizationLogs(): HasMany
    {
        return $this->hasMany(CartOptimizationLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getTotal(): float
    {
        return $this->items->sum(function (CartItem $item) {
            return $item->getSubtotal();
        });
    }

    public function getItemCount(): int
    {
        return $this->items->sum('quantity');
    }
}

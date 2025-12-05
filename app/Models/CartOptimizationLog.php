<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartOptimizationLog extends Model
{
    /** @use HasFactory<\Database\Factories\CartOptimizationLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'cart_id',
        'customer_id',
        'mode',
        'original_total',
        'optimized_total',
        'total_savings',
        'items_analyzed',
        'items_optimized',
        'optimization_data',
        'applied',
        'applied_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_total' => 'decimal:2',
            'optimized_total' => 'decimal:2',
            'total_savings' => 'decimal:2',
            'optimization_data' => 'array',
            'applied' => 'boolean',
            'applied_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function markAsApplied(): void
    {
        $this->update([
            'applied' => true,
            'applied_at' => now(),
        ]);
    }

    public function getSavingsPercentage(): float
    {
        if ($this->original_total <= 0) {
            return 0;
        }

        return ($this->total_savings / $this->original_total) * 100;
    }
}

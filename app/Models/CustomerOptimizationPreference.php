<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerOptimizationPreference extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerOptimizationPreferenceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'preferred_mode',
        'include_similar',
        'price_weight',
        'delivery_weight',
        'stock_weight',
        'match_weight',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'include_similar' => 'boolean',
            'price_weight' => 'decimal:2',
            'delivery_weight' => 'decimal:2',
            'stock_weight' => 'decimal:2',
            'match_weight' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return array{price: float, delivery: float, stock: float, match: float}
     */
    public function getWeights(): array
    {
        return [
            'price' => (float) $this->price_weight,
            'delivery' => (float) $this->delivery_weight,
            'stock' => (float) $this->stock_weight,
            'match' => (float) $this->match_weight,
        ];
    }
}

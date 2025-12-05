<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'name',
        'description',
        'brand',
        'category',
        'unit',
    ];

    /**
     * @return HasMany<DistributorProduct, $this>
     */
    public function distributorProducts(): HasMany
    {
        return $this->hasMany(DistributorProduct::class);
    }

    /**
     * @return BelongsToMany<Distributor, $this>
     */
    public function distributors(): BelongsToMany
    {
        return $this->belongsToMany(Distributor::class, 'distributor_products')
            ->withPivot(['price', 'stock_quantity', 'stock_status', 'delivery_days', 'shipping_cost', 'is_available'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<ProductAlternative, $this>
     */
    public function alternatives(): HasMany
    {
        return $this->hasMany(ProductAlternative::class);
    }

    /**
     * @return HasMany<ProductAlternative, $this>
     */
    public function alternativeOf(): HasMany
    {
        return $this->hasMany(ProductAlternative::class, 'alternative_product_id');
    }
}

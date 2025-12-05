<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAlternative extends Model
{
    /** @use HasFactory<\Database\Factories\ProductAlternativeFactory> */
    use HasFactory;

    public const MATCH_TYPE_SAME_BRAND = 'same_brand';

    public const MATCH_TYPE_SIMILAR_ITEM = 'similar_item';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'alternative_product_id',
        'match_type',
        'similarity_score',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'similarity_score' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function alternativeProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'alternative_product_id');
    }

    public function isSameBrand(): bool
    {
        return $this->match_type === self::MATCH_TYPE_SAME_BRAND;
    }

    public function isSimilarItem(): bool
    {
        return $this->match_type === self::MATCH_TYPE_SIMILAR_ITEM;
    }
}

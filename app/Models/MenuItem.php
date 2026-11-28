<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    use SoftDeletes;

    protected $fillable =
    [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'image',
        'is_available',
        'is_best_seller',
        'is_new',
        'is_promo',
        'promo_price',
        'sort_order',
        'track_stock',
        'stock',
        'low_stock_threshold'
    ];

    protected $casts = [
        'price' => 'integer',
        'is_available' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_new' => 'boolean',
        'is_promo' => 'boolean',
        'promo_price' => 'integer',
        'track_stock' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getCurrentPriceAttribute(): int
    {
        return ($this->is_promo && $this->promo_price) ? $this->promo_price : $this->price;
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && $this->stock > 0 && $this->stock <= $this->low_stock_threshold;
    }

    public function stockMovements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isSoldOut(): bool
    {
        return ! $this->is_available || ($this->track_stock && $this->stock <= 0);
    }

    protected static function booted(): void
    {
        static::saving(function (MenuItem $item) {
            if ($item->track_stock && $item->stock <= 0) {
                $item->is_available = false;
            }
        });
    }
}

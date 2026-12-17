<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /**
     * Les champs que Laravel est autorisé à remplir en masse.
     */
    protected $fillable = [
        'name',
        'category_id',
        'price',
        'sale_price',
        'stock',
        'unit',
        'origin',
        'description',
        'image',
        'active',
        'featured',
        'version',
    ];

    /**
     * Conversion automatique de certains champs.
     */
    protected $casts = [
        'price' => 'integer',
        'sale_price' => 'integer',
        'stock' => 'integer',
        'version' => 'integer',
        'active' => 'boolean',
        'featured' => 'boolean',
    ];

    /**
     * Un produit appartient à une catégorie.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /**
     * Les champs que Laravel est autorisé à remplir en masse.
     */
    protected $fillable = [
        'name',
        'color',
        'image',
    ];

    /**
     * Une catégorie possède plusieurs produits.
     *
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}

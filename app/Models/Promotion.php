<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $percentage
 * @property bool $active
 * @property Carbon|null $expires_at
 */
class Promotion extends Model
{
    protected $fillable = [
        'code',
        'percentage',
        'active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'integer',
            'active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Scope promotions that are active and not expired.
     *
     * @param  Builder<Promotion>  $query
     * @return Builder<Promotion>
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('active', true)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));
    }
}

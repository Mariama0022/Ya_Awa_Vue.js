<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'en_attente';

    public const STATUS_IN_PROGRESS = 'en_cours';

    public const STATUS_PREPARING = 'en_preparation';

    public const STATUS_DELIVERED = 'livree';

    public const STATUS_COMPLETED = 'terminee';

    public const STATUS_CANCELLED = 'annulee';

    protected $hidden = [
        'user_id',
        'checkout_token',
    ];

    protected $fillable = [
        'user_id',
        'reference',
        'checkout_token',
        'delivery_zone_id',
        'zone_name',
        'adresse',
        'fulfillment_mode',
        'note',
        'sub_total',
        'discount_percentage',
        'discount_amount',
        'total',
        'statut',
        'stock_applied',
        'stock_restored',
        'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'delivery_zone_id' => 'integer',
            'sub_total' => 'integer',
            'discount_percentage' => 'integer',
            'discount_amount' => 'integer',
            'total' => 'integer',
            'stock_applied' => 'boolean',
            'stock_restored' => 'boolean',
            'canceled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<DeliveryZone, $this>
     */
    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

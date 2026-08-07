<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hold temporal de inventario (ver la migración create_stock_reservations_table
 * y StockService::reserveCart()/reservedQuantity()) -- nunca se crea/borra a
 * mano fuera de StockService, mismo criterio que Stock/StockMovement (única
 * puerta de entrada).
 */
class StockReservation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    /** Reservas todavía vigentes -- las vencidas ya no cuentan contra el stock disponible. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }
}

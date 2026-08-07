<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity_change' => 'integer',
        'quantity_after' => 'integer',
    ];

    /**
     * Ledger append-only: una vez escrito, un movimiento no se edita ni se
     * borra -- es el registro de auditoría de todo cambio de stock (mismo
     * espíritu que Product::booted() valida invariantes de negocio a nivel
     * de modelo, acá se protege la integridad del historial).
     */
    protected static function booted(): void
    {
        static::updating(function (self $movement) {
            throw new \LogicException('Los movimientos de stock son de solo lectura, no se pueden editar.');
        });

        static::deleting(function (self $movement) {
            throw new \LogicException('Los movimientos de stock son de solo lectura, no se pueden eliminar.');
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

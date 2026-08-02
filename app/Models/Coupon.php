<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public const TYPES = [
        'percentage' => 'Porcentaje (%)',
        'fixed' => 'Monto fijo (S/)',
    ];

    /**
     * Solo mayúsculas A-Z y dígitos 0-9 -- sin espacios, tildes ni símbolos/emojis.
     * Usado tanto al guardar desde Filament como al validar lo que escribe el
     * cliente en el checkout, para que ambos lados compartan exactamente la
     * misma regla (ver CouponResource::form() y Checkout::aplicarCupon()).
     */
    public static function normalizeCode(string $raw): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $raw) ?: $raw;

        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $ascii));
    }

    /**
     * Null si el cupón se puede aplicar al subtotal dado, o el motivo (para
     * mostrar al cliente en el checkout) si no. Centraliza toda la validación
     * para que Checkout::aplicarCupon() y la revalidación en calcularTotal()
     * usen exactamente la misma lógica.
     */
    public function razonInvalidez(float $subtotal): ?string
    {
        if (! $this->active) {
            return 'Este cupón ya no está disponible.';
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Este cupón todavía no está vigente.';
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'Este cupón ya venció.';
        }

        if ($this->usage_limit !== null && $this->times_used >= $this->usage_limit) {
            return 'Este cupón alcanzó su límite de usos.';
        }

        if ($this->min_order_amount && $subtotal < (float) $this->min_order_amount) {
            return 'Este cupón requiere un pedido mínimo de S/ ' . number_format((float) $this->min_order_amount, 2) . '.';
        }

        return null;
    }

    public function esValidoPara(float $subtotal): bool
    {
        return $this->razonInvalidez($subtotal) === null;
    }

    /** Descuento nunca supera el subtotal (evita totales negativos con cupones de monto fijo grandes). */
    public function calcularDescuento(float $subtotal): float
    {
        $descuento = $this->type === 'percentage'
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        return round(min($descuento, $subtotal), 2);
    }
}

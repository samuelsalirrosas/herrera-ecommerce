<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingFreeRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    /**
     * Catálogo de tipos de regla soportados -- agregar un tipo nuevo implica
     * sumar una entrada acá, una clase Evaluator en App\Support\ShippingFreeRules
     * y registrarla en ShippingFreeRuleResolver::EVALUATORS.
     */
    public const TYPES = [
        'min_order_amount' => 'Monto mínimo de pedido',
        'any_product_badge' => 'Al menos 1 producto con envío gratis',
        'all_products_badge' => 'Todos los productos con envío gratis',
    ];
}

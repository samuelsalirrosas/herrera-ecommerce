<?php

namespace App\Support\ShippingFreeRules;

use App\Models\ShippingFreeRule;

/** Tipo "all_products_badge": envío gratis SOLO SI TODOS los productos traen el badge "Envío gratis". */
class AllProductsBadgeEvaluator implements ShippingFreeRuleEvaluator
{
    public function __construct(private ShippingFreeRule $rule)
    {
    }

    public function applies(array $cartItems, float $subtotal): bool
    {
        if (empty($cartItems)) {
            return false;
        }

        return collect($cartItems)->every(fn (array $item) => $item['tiene_envio_gratis'] ?? false);
    }
}

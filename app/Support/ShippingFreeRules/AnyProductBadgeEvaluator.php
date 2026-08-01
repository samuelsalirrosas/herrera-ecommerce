<?php

namespace App\Support\ShippingFreeRules;

use App\Models\ShippingFreeRule;

/** Tipo "any_product_badge": envío gratis si AL MENOS 1 producto trae el badge "Envío gratis". */
class AnyProductBadgeEvaluator implements ShippingFreeRuleEvaluator
{
    public function __construct(private ShippingFreeRule $rule)
    {
    }

    public function applies(array $cartItems, float $subtotal): bool
    {
        return collect($cartItems)->contains(fn (array $item) => $item['tiene_envio_gratis'] ?? false);
    }
}

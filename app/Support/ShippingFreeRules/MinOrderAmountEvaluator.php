<?php

namespace App\Support\ShippingFreeRules;

use App\Models\ShippingFreeRule;

/** Tipo "min_order_amount": envío gratis si el subtotal alcanza $rule->value. */
class MinOrderAmountEvaluator implements ShippingFreeRuleEvaluator
{
    public function __construct(private ShippingFreeRule $rule)
    {
    }

    public function applies(array $cartItems, float $subtotal): bool
    {
        if ($this->rule->value === null) {
            return false;
        }

        return $subtotal >= (float) $this->rule->value;
    }
}

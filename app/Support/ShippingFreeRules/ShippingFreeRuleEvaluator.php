<?php

namespace App\Support\ShippingFreeRules;

/**
 * Contrato de un tipo de regla de envío gratis (ver App\Models\ShippingFreeRule::TYPES).
 * Agregar un tipo de regla nuevo es agregar una clase que implemente esto y
 * registrarla en ShippingFreeRuleResolver::EVALUATORS -- no reescribir la
 * evaluación completa.
 */
interface ShippingFreeRuleEvaluator
{
    /**
     * @param array $cartItems Mismo formato que Checkout::$cartItems -- cada item
     *   trae 'tiene_envio_gratis' (bool) precalculado por producto.
     */
    public function applies(array $cartItems, float $subtotal): bool;
}

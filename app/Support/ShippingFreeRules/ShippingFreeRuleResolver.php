<?php

namespace App\Support\ShippingFreeRules;

use App\Models\ShippingFreeRule;

/**
 * Punto único de evaluación: toma todas las reglas `active` de la tabla
 * shipping_free_rules y libera el envío gratis del pedido si CUALQUIERA de
 * ellas se cumple (OR entre reglas activas). Agregar un tipo de regla nuevo es
 * agregar una clase Evaluator + una entrada acá, no tocar esta lógica.
 */
class ShippingFreeRuleResolver
{
    private const EVALUATORS = [
        'min_order_amount' => MinOrderAmountEvaluator::class,
        'any_product_badge' => AnyProductBadgeEvaluator::class,
        'all_products_badge' => AllProductsBadgeEvaluator::class,
    ];

    public static function envioGratisAplica(array $cartItems, float $subtotal): bool
    {
        $reglasActivas = ShippingFreeRule::where('active', true)->get();

        foreach ($reglasActivas as $regla) {
            $evaluatorClass = self::EVALUATORS[$regla->type] ?? null;

            if (! $evaluatorClass) {
                continue;
            }

            $evaluator = new $evaluatorClass($regla);

            if ($evaluator->applies($cartItems, $subtotal)) {
                return true;
            }
        }

        return false;
    }
}

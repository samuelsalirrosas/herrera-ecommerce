<?php

return [
    'timeline' => [
        1 => ['label' => 'Carrito de compras', 'label_short' => 'Carrito', 'sub' => 'Revisa tus productos'],
        2 => ['label' => 'Entrega', 'sub' => 'Elige dónde recibir tu compra'],
        3 => ['label' => 'Pago', 'sub' => 'Elige cómo vas a pagar'],
    ],

    'title' => 'Carrito de compras',
    'drawer_title' => 'Tu Carrito (:count)',
    'empty_title' => 'Todavía no tienes productos en tu carrito',
    'empty_desc' => 'Revisa todos los productos que tenemos para ti.',
    'continue_shopping' => 'Seguir comprando',
    'discover_products' => 'Descubrir productos',
    'recommended_title' => 'Te podría interesar',
    'view_more' => 'Ver más',
    'summary_title' => 'Resumen de compra',
    'subtotal' => 'Subtotal',
    'discount' => 'Descuento',
    'total' => 'Total',
    'remove_item' => 'Eliminar producto',
    'clear_cart' => 'Vaciar carrito',
    'clear_cart_confirm' => '¿Estás seguro?',
    'clear_cart_confirm_yes' => 'Sí, vaciar',
    'clear_cart_loading' => 'Vaciando',
    'decrease_qty' => 'Reducir cantidad',
    'increase_qty' => 'Aumentar cantidad',
    'subtotal_item' => 'Subtotal',

    'checkout_button_proceed' => 'Proceder al Pago',
    'checkout_button_continue' => 'Continuar',
    'checkout_button_go_to_cart' => 'Pagar ahora',
    'checkout_button_processing' => 'Procesando',
    'free_shipping_alert' => '¡Tu pedido cumple los requisitos para <strong>envío gratis</strong>!',
    'not_free_shipping_alert' => 'Podrás ver el costo de envío en el siguiente paso.',

    'orphan_single' => '":name" ya no está disponible en su presentación anterior y fue removido del carrito. Vuelve a agregarlo desde la tienda.',
    'orphan_multiple' => 'Algunos productos (:names) ya no están disponibles en su presentación anterior y fueron removidos del carrito. Vuelve a agregarlos desde la tienda.',

    // Chequeo suave de stock en /carrito (ver CartComponent::$stockIssues).
    'out_of_stock_alert' => 'Agotado temporalmente',
    'partial_stock_alert' => 'Máximo disponible: :available',
    'unavailable_section_title' => 'No disponibles para esta compra',
    'max_qty_reached' => 'Cantidad máxima disponible',
    'notify_stock' => 'Notificarme',
    'notify_stock_confirmed' => 'Recibirás un aviso',
];

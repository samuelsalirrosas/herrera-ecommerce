<?php

return [
    'modal_title' => 'Selecciona una sede',
    'shipping_modal_title' => '¿A dónde lo enviamos?',
    'department_label' => 'Departamento',
    'province_label' => 'Provincia',
    'district_label' => 'Distrito',
    'select_department' => 'Selecciona un departamento',
    'select_province' => 'Selecciona una provincia',
    'select_district' => 'Selecciona un distrito',
    'no_shipping_zone_found' => 'Aún no tenemos cobertura de envío calculada para esta ubicación.',
    'shipping_result_prefix' => 'Envío a',
    'shipping_modal_confirm' => 'Listo',
    'pickup_result_prefix' => 'Retiro en:',
    'free_label' => 'Gratis',
    'no_pickup_points' => 'Aún no tenemos puntos de retiro disponibles.',
    'breadcrumb_catalog_fallback' => 'Catálogo',
    'variant_section_title' => 'Presentación',
    'variant_select_hint' => 'Selecciona presentación',
    // ":qty" se reemplaza en JS (variant-picker.blade.php), no vía el segundo
    // argumento de __() -- el texto viaja UNA vez renderizado a Alpine y se
    // reusa por cada presentación del carrusel, cada una con su propia
    // cantidad ya en el carrito.
    'already_in_cart' => 'Ya tienes :qty',
    // Tooltip del contador flotante de cada tarjeta de presentación (ver
    // ".pd-variant-qty-badge" en product-buybox-core.blade.php) -- a
    // diferencia de "already_in_cart" (texto fijo "Ya tienes :qty", pensado
    // para ir seguido de otra palabra en el modal de vista rápida), estas 2
    // claves SÍ resuelven singular/plural completo porque acá el tooltip es
    // la frase entera y sola.
    'qty_in_cart_tooltip_one' => 'Tienes 1 producto',
    'qty_in_cart_tooltip_other' => 'Tienes :qty productos',
    'price_from' => 'Desde',
    'add_to_cart' => 'Agregar al carrito',
    'buy_now' => 'Comprar ahora',
    'add_to_favorites' => 'Agregar a favoritos',
    'shipping_section_title' => 'Envío y disponibilidad',
    'free_shipping_banner_product' => 'Este producto incluye <strong>Envío GRATIS</strong>',
    'free_shipping_banner_threshold' => '¡<strong>Envío GRATIS</strong> en pedidos mayores a S/ :amount!',
    'home_delivery_title' => 'Envío a domicilio',
    'home_delivery_desc' => 'Consulta el costo de envío a tu distrito.',
    'pickup_title' => 'Retiro en local',
    'pickup_desc' => 'Gratis en nuestras sedes.',
    'calculate_cost' => 'Consultar costo',
    'view_stores' => 'Ver tiendas',
    'tech_sheet_title' => 'Ficha Técnica',
    'our_story_badge' => 'Nuestra Historia',
    'story_heading' => 'El Legado de :name',
    'story_quote' => '"Cada grano cuenta el esfuerzo de productores locales que preservan técnicas ancestrales. Un proceso artesanal que garantiza pureza y energía diaria."',
    'story_read_more' => 'Leer más',
    'recommended_title' => 'Más opciones similares',
    'thumbnail_alt' => 'Miniatura',
    'variant_label' => 'Presentación: :variant',
    'price_at_only' => 'A solo',
    'prev_photo' => 'Foto anterior',
    'next_photo' => 'Foto siguiente',
    // Badges automáticos por stock en /tienda (ver Product::isOutOfStock()/hasLowStock()) --
    // a diferencia del resto de badges de esta tabla, estos dos NO vienen de la tabla
    // "badges" ni de Filament: se calculan al vuelo a partir del stock real, así que viven
    // acá como texto plano en vez de filas editables (ver comentario en BadgeSeeder.php
    // sobre por qué "Agotado"/"Sin Stock" se retiraron del catálogo manual).
    'out_of_stock_badge' => 'Agotado',
    'low_stock_badge' => 'Últimas unidades',
];

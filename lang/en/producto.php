<?php

return [
    'modal_title' => 'Select a store',
    'shipping_modal_title' => 'Where should we ship it?',
    'department_label' => 'Department',
    'province_label' => 'Province',
    'district_label' => 'District',
    'select_department' => 'Select a department',
    'select_province' => 'Select a province',
    'select_district' => 'Select a district',
    'no_shipping_zone_found' => "We don't have a calculated shipping cost for this location yet.",
    'shipping_result_prefix' => 'Shipping to',
    'shipping_modal_confirm' => 'Done',
    'pickup_result_prefix' => 'Pickup at:',
    'free_label' => 'Free',
    'no_pickup_points' => 'No pickup points available yet.',
    'breadcrumb_catalog_fallback' => 'Catalog',
    'variant_section_title' => 'Options',
    'variant_select_hint' => 'Select an option to continue.',
    'already_in_cart' => 'You have :qty',
    // Tooltip for the floating counter on each option card (see
    // ".pd-variant-qty-badge" in product-buybox-core.blade.php) -- unlike
    // "already_in_cart" (fixed "You have :qty", meant to be followed by
    // another word in the quick-view modal), these 2 keys DO resolve the
    // full singular/plural phrase, since here the tooltip is the whole
    // sentence on its own.
    'qty_in_cart_tooltip_one' => 'You have 1 product',
    'qty_in_cart_tooltip_other' => 'You have :qty products',
    'price_from' => 'From',
    'add_to_cart' => 'Add to cart',
    'buy_now' => 'Buy now',
    'add_to_favorites' => 'Add to favorites',
    'shipping_section_title' => 'Shipping & availability',
    'free_shipping_banner_product' => 'This product includes <strong>FREE Shipping</strong>',
    'free_shipping_banner_threshold' => '<strong>FREE shipping</strong> on orders over S/ :amount!',
    'home_delivery_title' => 'Home delivery',
    'home_delivery_desc' => 'Check the shipping cost to your district.',
    'pickup_title' => 'Store pickup',
    'pickup_desc' => 'Free at our locations.',
    'calculate_cost' => 'Calculate Cost',
    'view_stores' => 'View Stores',
    'tech_sheet_title' => 'Technical Sheet',
    'our_story_badge' => 'Our Story',
    'story_heading' => 'The Legacy of :name',
    'story_quote' => '"Every bean carries the effort of local producers who preserve ancestral techniques. An artisanal process that guarantees purity and daily energy."',
    'story_read_more' => 'Read more',
    'recommended_title' => 'More similar options',
    'thumbnail_alt' => 'Thumbnail',
    'variant_label' => 'Option: :variant',
    'price_at_only' => 'Only',
    'prev_photo' => 'Previous photo',
    'next_photo' => 'Next photo',
    // Automatic stock badges in /tienda (see Product::isOutOfStock()/hasLowStock()) --
    // unlike the rest of this file's badges, these two are computed on the fly from
    // real stock, not rows from the "badges" table/Filament, so they live here as plain
    // text (see the comment in BadgeSeeder.php about why "Agotado"/"Sin Stock" were
    // removed from the manual catalog).
    'out_of_stock_badge' => 'Sold out',
    'low_stock_badge' => 'Last units left',
];

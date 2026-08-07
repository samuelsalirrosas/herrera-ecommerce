<?php

return [
    'timeline' => [
        1 => ['label' => 'Cart', 'sub' => 'Review your products'],
        2 => ['label' => 'Delivery', 'sub' => 'Choose where to receive your order'],
        3 => ['label' => 'Payment', 'sub' => 'Choose how to pay'],
    ],

    'title' => 'Shopping cart',
    'drawer_title' => 'Your Cart (:count)',
    'empty_title' => 'You don\'t have any products in your cart yet',
    'empty_desc' => 'Check out all the products we have for you.',
    'continue_shopping' => 'Keep shopping',
    'discover_products' => 'Discover products',
    'recommended_title' => 'You might be interested',
    'view_more' => 'View more',
    'summary_title' => 'Purchase Summary',
    'subtotal' => 'Subtotal',
    'discount' => 'Discount',
    'total' => 'Total',
    'remove_item' => 'Remove product',
    'clear_cart' => 'Clear cart',
    'clear_cart_confirm' => 'Are you sure?',
    'clear_cart_confirm_yes' => 'Yes, clear it',
    'clear_cart_loading' => 'Clearing',
    'decrease_qty' => 'Decrease quantity',
    'increase_qty' => 'Increase quantity',
    'subtotal_item' => 'Subtotal',

    'checkout_button_proceed' => 'Proceed to Payment',
    'checkout_button_continue' => 'Continue',
    'checkout_button_go_to_cart' => 'Pay now',
    'checkout_button_processing' => 'Processing...',
    'free_shipping_alert' => 'Your order qualifies for <strong>FREE shipping</strong>!',

    'orphan_single' => '":name" is no longer available in its previous option and was removed from your cart. Add it again from the shop.',
    'orphan_multiple' => 'Some products (:names) are no longer available in their previous option and were removed from your cart. Add them again from the shop.',

    // Soft stock check on /carrito (see CartComponent::$stockIssues).
    'out_of_stock_alert' => 'Temporarily out of stock',
    'partial_stock_alert' => 'Available: :available',
    'unavailable_section_title' => 'Not available for this purchase',
    'max_qty_reached' => 'Maximum available quantity',
    'notify_stock' => 'Notify me when back in stock',
    'notify_stock_confirmed' => 'We\'ll notify you when it\'s back in stock',
];

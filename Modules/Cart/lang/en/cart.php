<?php

/* Cart page, cart JSON/API messages and cart validation messages: __('cart::cart.<key>'). */

return [
    // Cart page
    'title' => 'Your cart',
    'breadcrumb' => 'Cart',
    'items_count' => ':count item|:count items',
    'empty_title' => 'Your cart is empty.',
    'empty_body' => 'Find something you love. It only takes a minute to order.',
    'start_shopping' => 'Start shopping',
    'popular_now' => 'Popular right now',
    'you_might_like' => 'You might like',
    'items_in_cart' => 'Items in your cart',
    'quantity_of' => 'Quantity of :name',
    'update' => 'Update',
    'remove' => 'Remove',
    'remove_item' => 'Remove :name',
    'summary' => 'Order summary',
    'subtotal' => 'Subtotal',
    'discount' => 'Discount',
    'items_total' => 'Items total',
    'delivery' => 'Delivery',
    'estimate' => '(estimate)',
    'payable' => 'Payable',
    'you_save_order' => 'You save :amount on this order',
    'checkout_total' => 'Checkout · :total',
    'needs_attention' => 'Some items need attention before you can check out.',
    'continue_shopping' => 'Continue shopping',
    'fee_note' => 'The final delivery fee is confirmed at checkout.',

    // Flash / JSON / API messages
    'loaded' => 'Cart loaded.',
    'added' => 'Added to your cart.',
    'added_api' => 'Added to cart.',
    'updated' => 'Cart updated.',
    'removed' => 'Item removed from your cart.',
    'removed_api' => 'Item removed from cart.',

    // Cart rules (CartService)
    'quantity_min' => 'The quantity must be at least 1.',
    'quantity_negative' => 'The quantity cannot be negative.',
    'product_removed' => '":name" is no longer available and was removed from your cart.',
    'item_removed' => 'An item that is no longer available was removed from your cart.',
    'issue_out_of_stock' => 'Out of stock. Remove it to continue.',
    'issue_only_available' => 'Only :count available. Please reduce the quantity.',
    'product_unavailable' => 'This product is not available.',
    'max_per_product' => 'You can buy at most :max of ":name".',
    'max_per_product_already' => 'You can buy at most :max of ":name". You already have :count in your cart.',
    'out_of_stock' => '":name" is out of stock.',
    'only_stock' => 'Only :stock of ":name" available.',
    'only_stock_already' => 'Only :stock of ":name" available. You already have :count in your cart.',
];

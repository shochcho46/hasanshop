<?php

// Setting module (en): admin settings pages, schema labels and the maintenance page.

return [
    'title' => 'Settings',
    'groups_nav' => 'Settings groups',
    'group_title' => ':group settings',
    'read_only' => 'You can view these settings but not change them.',
    'fix_errors' => 'Please fix the highlighted fields.',
    'secret_saved_placeholder' => '•••• saved (leave empty to keep)',
    'secret_not_set' => 'Not set',
    'secret_saved' => '•••• saved',
    'clear_saved' => 'Clear the saved value',
    'remove_file' => 'Remove',
    'save_group' => 'Save :group settings',
    'saved' => ':group settings saved.',
    'svg_unsafe' => 'The logo SVG contains scripts or event handlers. Upload a plain SVG, PNG or WebP.',
    'payment_method_required' => 'Enable at least one payment method.',
    'api_loaded' => 'Settings loaded.',

    'maintenance' => [
        'title' => ':store · Under maintenance',
        'heading' => ':store will be back soon',
        'message' => 'We are down for scheduled maintenance. Please check back soon.',
        'call' => 'Need help? Call',
    ],

    'groups' => [
        'general' => 'General',
        'checkout' => 'Checkout',
        'delivery' => 'Delivery',
        'payment' => 'Payment',
        'courier' => 'Courier',
        'inventory' => 'Inventory',
        'notification' => 'Notification',
        'pages' => 'Pages',
    ],

    // Lower-case group names used inside sentences ("Save general settings").
    'groups_lower' => [
        'general' => 'general',
        'checkout' => 'checkout',
        'delivery' => 'delivery',
        'payment' => 'payment',
        'courier' => 'courier',
        'inventory' => 'inventory',
        'notification' => 'notification',
        'pages' => 'pages',
    ],

    'fields' => [
        'general' => [
            'store_name' => ['label' => 'Store name'],
            'logo' => ['label' => 'Logo', 'help' => 'jpg, jpeg, png, webp or svg, up to 2 MB.'],
            'favicon' => ['label' => 'Favicon', 'help' => 'ico or png, up to 1 MB.'],
            'phone' => ['label' => 'Phone'],
            'email' => ['label' => 'Email'],
            'address' => ['label' => 'Address'],
            'currency_symbol' => ['label' => 'Currency symbol'],
            'default_locale' => ['label' => 'Default language', 'help' => 'Visitors can still switch with the বাংলা / English toggle; their choice is remembered.'],
            'timezone' => ['label' => 'Timezone'],
            'site_status' => ['label' => 'Site status', 'help' => 'Maintenance closes the storefront. Admin pages stay available.'],
            'facebook' => ['label' => 'Facebook URL'],
            'instagram' => ['label' => 'Instagram URL'],
            'youtube' => ['label' => 'YouTube URL'],
            'tiktok' => ['label' => 'TikTok URL'],
            'hero_title' => ['label' => 'Hero title'],
            'hero_subtitle' => ['label' => 'Hero subtitle'],
            'hero_image' => ['label' => 'Hero image', 'help' => 'jpg, jpeg, png or webp, up to 4 MB.'],
            'announcement_text' => ['label' => 'Announcement text'],
        ],
        'checkout' => [
            'guest_checkout_enabled' => ['label' => 'Allow guest checkout'],
            'registration_enabled' => ['label' => 'Allow customer registration'],
            'cod_enabled' => ['label' => 'Cash on delivery'],
            'online_payment_enabled' => ['label' => 'Online payment', 'help' => 'Shown at checkout only when a gateway is configured.'],
        ],
        'delivery' => [
            'default_fee' => ['label' => 'Default delivery fee'],
            'location_based_enabled' => ['label' => 'Location-based fees (inside / outside Dhaka)'],
            'inside_dhaka_fee' => ['label' => 'Inside Dhaka fee'],
            'outside_dhaka_fee' => ['label' => 'Outside Dhaka fee'],
            'free_delivery_threshold' => ['label' => 'Free delivery threshold', 'help' => 'Orders with a subtotal at or above this amount ship free. Leave empty to disable.'],
            'instructions' => ['label' => 'Delivery instructions'],
        ],
        'payment' => [
            'gateway' => ['label' => 'Online gateway'],
            'sslcommerz_store_id' => ['label' => 'SSLCommerz store ID'],
            'sslcommerz_store_password' => ['label' => 'SSLCommerz store password'],
            'sandbox' => ['label' => 'Sandbox mode'],
        ],
        'courier' => [
            'steadfast_enabled' => ['label' => 'Enable Steadfast'],
            'steadfast_api_key' => ['label' => 'Steadfast API key'],
            'steadfast_secret_key' => ['label' => 'Steadfast secret key'],
            'steadfast_base_url' => ['label' => 'Steadfast base URL'],
            'pickup_name' => ['label' => 'Pickup contact name'],
            'pickup_phone' => ['label' => 'Pickup phone'],
            'pickup_address' => ['label' => 'Pickup address'],
            'webhook_token' => ['label' => 'Webhook bearer token', 'help' => 'The same token you configure in the Steadfast panel (at least 16 characters).'],
        ],
        'inventory' => [
            'enabled' => ['label' => 'Track stock'],
            'low_stock_threshold' => ['label' => 'Low stock threshold'],
            'reservation_policy' => ['label' => 'Stock reservation policy'],
        ],
        'notification' => [
            'order_confirmation_sms' => ['label' => 'Send order confirmation SMS'],
            'order_status_sms' => ['label' => 'Send order status SMS'],
            'admin_new_order_email' => ['label' => 'Email admin on new order'],
            'admin_notify_email' => ['label' => 'Admin notification email'],
        ],
        'pages' => [
            'about' => ['label' => 'About us', 'help' => 'Shown at /page/about. Plain text; leave a blank line between paragraphs.'],
            'privacy' => ['label' => 'Privacy policy', 'help' => 'Shown at /page/privacy.'],
            'terms' => ['label' => 'Terms and conditions', 'help' => 'Shown at /page/terms.'],
            'returns' => ['label' => 'Return policy', 'help' => 'Shown at /page/return-policy.'],
        ],
    ],

    // Select option labels: options.<group>.<key>.<value> ('none' stands for the empty value).
    'options' => [
        'general' => [
            'site_status' => ['live' => 'Live', 'maintenance' => 'Maintenance'],
        ],
        'payment' => [
            'gateway' => ['none' => 'None', 'sslcommerz' => 'SSLCommerz'],
        ],
        'inventory' => [
            'reservation_policy' => ['deduct_on_order' => 'Deduct stock when the order is placed'],
        ],
    ],
];

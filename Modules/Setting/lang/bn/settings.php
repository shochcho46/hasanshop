<?php

// সেটিং মডিউল (bn): অ্যাডমিন সেটিংস পেজ, স্কিমার লেবেল ও মেইনটেন্যান্স পেজ।

return [
    'title' => 'সেটিংস',
    'groups_nav' => 'সেটিংসের বিভাগ',
    'group_title' => ':group সেটিংস',
    'read_only' => 'আপনি এই সেটিংস দেখতে পারবেন, কিন্তু বদলাতে পারবেন না।',
    'fix_errors' => 'চিহ্নিত ঘরগুলো ঠিক করুন।',
    'secret_saved_placeholder' => '•••• সংরক্ষিত (আগেরটা রাখতে খালি রাখুন)',
    'secret_not_set' => 'সেট করা নেই',
    'secret_saved' => '•••• সংরক্ষিত',
    'clear_saved' => 'সংরক্ষিত মান মুছে ফেলুন',
    'remove_file' => 'সরিয়ে ফেলুন',
    'save_group' => ':group সেটিংস সংরক্ষণ করুন',
    'saved' => ':group সেটিংস সংরক্ষণ করা হয়েছে।',
    'svg_unsafe' => 'লোগোর SVG ফাইলে স্ক্রিপ্ট বা ইভেন্ট হ্যান্ডলার আছে। সাধারণ SVG, PNG বা WebP আপলোড করুন।',
    'payment_method_required' => 'অন্তত একটি পেমেন্ট পদ্ধতি চালু রাখুন।',
    'api_loaded' => 'সেটিংস লোড হয়েছে।',

    'maintenance' => [
        'title' => ':store · রক্ষণাবেক্ষণ চলছে',
        'heading' => ':store শিগগিরই ফিরে আসছে',
        'message' => 'নির্ধারিত রক্ষণাবেক্ষণের কাজ চলছে। কিছুক্ষণ পর আবার চেষ্টা করুন।',
        'call' => 'সাহায্য লাগবে? কল করুন',
    ],

    'groups' => [
        'general' => 'সাধারণ',
        'checkout' => 'চেকআউট',
        'delivery' => 'ডেলিভারি',
        'payment' => 'পেমেন্ট',
        'courier' => 'কুরিয়ার',
        'inventory' => 'স্টক',
        'notification' => 'নোটিফিকেশন',
        'pages' => 'পেজ',
    ],

    'groups_lower' => [
        'general' => 'সাধারণ',
        'checkout' => 'চেকআউট',
        'delivery' => 'ডেলিভারি',
        'payment' => 'পেমেন্ট',
        'courier' => 'কুরিয়ার',
        'inventory' => 'স্টক',
        'notification' => 'নোটিফিকেশন',
        'pages' => 'পেজ',
    ],

    'fields' => [
        'general' => [
            'store_name' => ['label' => 'দোকানের নাম'],
            'logo' => ['label' => 'লোগো', 'help' => 'jpg, jpeg, png, webp বা svg, সর্বোচ্চ ২ MB।'],
            'favicon' => ['label' => 'ফেভিকন', 'help' => 'ico বা png, সর্বোচ্চ ১ MB।'],
            'phone' => ['label' => 'ফোন'],
            'email' => ['label' => 'ইমেইল'],
            'address' => ['label' => 'ঠিকানা'],
            'currency_symbol' => ['label' => 'মুদ্রার চিহ্ন'],
            'default_locale' => ['label' => 'ডিফল্ট ভাষা', 'help' => 'ভিজিটররা বাংলা / English টগল দিয়ে ভাষা বদলাতে পারবেন; তাদের পছন্দ মনে রাখা হবে।'],
            'timezone' => ['label' => 'টাইমজোন'],
            'site_status' => ['label' => 'সাইটের অবস্থা', 'help' => 'মেইনটেন্যান্স চালু করলে দোকান বন্ধ থাকবে। অ্যাডমিন পেজ চালু থাকবে।'],
            'facebook' => ['label' => 'ফেসবুক লিংক'],
            'instagram' => ['label' => 'ইনস্টাগ্রাম লিংক'],
            'youtube' => ['label' => 'ইউটিউব লিংক'],
            'tiktok' => ['label' => 'টিকটক লিংক'],
            'hero_title' => ['label' => 'হিরো শিরোনাম'],
            'hero_subtitle' => ['label' => 'হিরো উপশিরোনাম'],
            'hero_image' => ['label' => 'হিরো ছবি', 'help' => 'jpg, jpeg, png বা webp, সর্বোচ্চ ৪ MB।'],
            'announcement_text' => ['label' => 'ঘোষণার লেখা'],
        ],
        'checkout' => [
            'guest_checkout_enabled' => ['label' => 'অ্যাকাউন্ট ছাড়া অর্ডার করতে দিন'],
            'registration_enabled' => ['label' => 'গ্রাহক রেজিস্ট্রেশন চালু রাখুন'],
            'cod_enabled' => ['label' => 'ক্যাশ অন ডেলিভারি'],
            'online_payment_enabled' => ['label' => 'অনলাইন পেমেন্ট', 'help' => 'গেটওয়ে সেট করা থাকলেই কেবল চেকআউটে দেখাবে।'],
        ],
        'delivery' => [
            'default_fee' => ['label' => 'ডিফল্ট ডেলিভারি চার্জ'],
            'location_based_enabled' => ['label' => 'এলাকাভিত্তিক চার্জ (ঢাকার ভেতরে / বাইরে)'],
            'inside_dhaka_fee' => ['label' => 'ঢাকার ভেতরে চার্জ'],
            'outside_dhaka_fee' => ['label' => 'ঢাকার বাইরে চার্জ'],
            'free_delivery_threshold' => ['label' => 'ফ্রি ডেলিভারির ন্যূনতম অর্ডার', 'help' => 'সাবটোটাল এই পরিমাণ বা তার বেশি হলে ডেলিভারি ফ্রি। বন্ধ রাখতে খালি রাখুন।'],
            'instructions' => ['label' => 'ডেলিভারি নির্দেশনা'],
        ],
        'payment' => [
            'gateway' => ['label' => 'অনলাইন গেটওয়ে'],
            'sslcommerz_store_id' => ['label' => 'SSLCommerz স্টোর আইডি'],
            'sslcommerz_store_password' => ['label' => 'SSLCommerz স্টোর পাসওয়ার্ড'],
            'sandbox' => ['label' => 'স্যান্ডবক্স (টেস্ট) মোড'],
        ],
        'courier' => [
            'steadfast_enabled' => ['label' => 'Steadfast চালু করুন'],
            'steadfast_api_key' => ['label' => 'Steadfast API কি'],
            'steadfast_secret_key' => ['label' => 'Steadfast সিক্রেট কি'],
            'steadfast_base_url' => ['label' => 'Steadfast বেস URL'],
            'pickup_name' => ['label' => 'পিকআপের যোগাযোগকারীর নাম'],
            'pickup_phone' => ['label' => 'পিকআপ ফোন'],
            'pickup_address' => ['label' => 'পিকআপ ঠিকানা'],
            'webhook_token' => ['label' => 'ওয়েবহুক বিয়ারার টোকেন', 'help' => 'Steadfast প্যানেলে যে টোকেন দিয়েছেন সেটিই (অন্তত ১৬ অক্ষর)।'],
        ],
        'inventory' => [
            'enabled' => ['label' => 'স্টক হিসাব রাখুন'],
            'low_stock_threshold' => ['label' => 'স্টক কম হওয়ার সীমা'],
            'reservation_policy' => ['label' => 'স্টক কাটার নিয়ম'],
        ],
        'notification' => [
            'order_confirmation_sms' => ['label' => 'অর্ডার কনফার্মেশন SMS পাঠান'],
            'order_status_sms' => ['label' => 'অর্ডার স্ট্যাটাস SMS পাঠান'],
            'admin_new_order_email' => ['label' => 'নতুন অর্ডারে অ্যাডমিনকে ইমেইল করুন'],
            'admin_notify_email' => ['label' => 'অ্যাডমিন নোটিফিকেশন ইমেইল'],
        ],
        'pages' => [
            'about' => ['label' => 'আমাদের সম্পর্কে', 'help' => '/page/about-এ দেখাবে। সাধারণ লেখা; অনুচ্ছেদের মাঝে একটি ফাঁকা লাইন রাখুন।'],
            'privacy' => ['label' => 'প্রাইভেসি পলিসি', 'help' => '/page/privacy-তে দেখাবে।'],
            'terms' => ['label' => 'শর্তাবলি', 'help' => '/page/terms-এ দেখাবে।'],
            'returns' => ['label' => 'রিটার্ন পলিসি', 'help' => '/page/return-policy-তে দেখাবে।'],
        ],
    ],

    'options' => [
        'general' => [
            'site_status' => ['live' => 'চালু', 'maintenance' => 'মেইনটেন্যান্স'],
        ],
        'payment' => [
            'gateway' => ['none' => 'কোনোটি নয়', 'sslcommerz' => 'SSLCommerz'],
        ],
        'inventory' => [
            'reservation_policy' => ['deduct_on_order' => 'অর্ডার দেওয়ার সাথে সাথে স্টক কাটা হবে'],
        ],
    ],
];

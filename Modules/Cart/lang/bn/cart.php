<?php

/* কার্ট পেজ, কার্টের JSON/API বার্তা ও যাচাইয়ের বার্তা। */

return [
    // Cart page
    'title' => 'আপনার কার্ট',
    'breadcrumb' => 'কার্ট',
    'items_count' => ':count টি পণ্য',
    'empty_title' => 'আপনার কার্ট খালি।',
    'empty_body' => 'পছন্দের কিছু খুঁজে নিন। অর্ডার করতে মাত্র এক মিনিট লাগে।',
    'start_shopping' => 'কেনাকাটা শুরু করুন',
    'popular_now' => 'এখন জনপ্রিয়',
    'you_might_like' => 'আপনার পছন্দ হতে পারে',
    'items_in_cart' => 'আপনার কার্টের পণ্য',
    'quantity_of' => ':name-এর পরিমাণ',
    'update' => 'আপডেট করুন',
    'remove' => 'সরিয়ে ফেলুন',
    'remove_item' => ':name সরিয়ে ফেলুন',
    'summary' => 'অর্ডারের সারসংক্ষেপ',
    'subtotal' => 'সাবটোটাল',
    'discount' => 'ছাড়',
    'items_total' => 'পণ্যের মোট দাম',
    'delivery' => 'ডেলিভারি চার্জ',
    'estimate' => '(আনুমানিক)',
    'payable' => 'মোট পরিশোধযোগ্য',
    'you_save_order' => 'এই অর্ডারে আপনার সাশ্রয় :amount',
    'checkout_total' => 'চেকআউট · :total',
    'needs_attention' => 'চেকআউটের আগে কিছু পণ্যে সমস্যা ঠিক করতে হবে।',
    'continue_shopping' => 'আরও কেনাকাটা করুন',
    'fee_note' => 'চূড়ান্ত ডেলিভারি চার্জ চেকআউটে নিশ্চিত করা হবে।',

    // Flash / JSON / API messages
    'loaded' => 'কার্ট লোড হয়েছে।',
    'added' => 'কার্টে যোগ হয়েছে।',
    'added_api' => 'কার্টে যোগ হয়েছে।',
    'updated' => 'কার্ট আপডেট হয়েছে।',
    'removed' => 'পণ্যটি কার্ট থেকে সরানো হয়েছে।',
    'removed_api' => 'পণ্যটি কার্ট থেকে সরানো হয়েছে।',

    // Cart rules (CartService)
    'quantity_min' => 'পরিমাণ অন্তত ১ হতে হবে।',
    'quantity_negative' => 'পরিমাণ শূন্যের কম হতে পারে না।',
    'product_removed' => '":name" এখন আর পাওয়া যাচ্ছে না, তাই আপনার কার্ট থেকে সরানো হয়েছে।',
    'item_removed' => 'একটি পণ্য এখন আর পাওয়া যাচ্ছে না, তাই আপনার কার্ট থেকে সরানো হয়েছে।',
    'issue_out_of_stock' => 'স্টকে নেই। এগোতে পণ্যটি সরিয়ে ফেলুন।',
    'issue_only_available' => 'মাত্র :count টি আছে। দয়া করে পরিমাণ কমান।',
    'product_unavailable' => 'এই পণ্যটি এখন পাওয়া যাচ্ছে না।',
    'max_per_product' => '":name" সর্বোচ্চ :max টি কিনতে পারবেন।',
    'max_per_product_already' => '":name" সর্বোচ্চ :max টি কিনতে পারবেন। আপনার কার্টে ইতিমধ্যে :count টি আছে।',
    'out_of_stock' => '":name" স্টকে নেই।',
    'only_stock' => '":name" মাত্র :stock টি আছে।',
    'only_stock_already' => '":name" মাত্র :stock টি আছে। আপনার কার্টে ইতিমধ্যে :count টি আছে।',
];

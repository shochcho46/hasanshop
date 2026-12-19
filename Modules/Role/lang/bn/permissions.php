<?php

// Display names for the seeded admin permissions (the stored keys never change). Custom permissions show their key.

return [
    'labels' => [
        'dashboard' => ['view' => 'ড্যাশবোর্ড দেখা'],
        'products' => ['view' => 'পণ্য দেখা', 'create' => 'পণ্য যোগ করা', 'edit' => 'পণ্য এডিট করা', 'delete' => 'পণ্য মুছে ফেলা'],
        'categories' => ['view' => 'ক্যাটাগরি দেখা', 'create' => 'ক্যাটাগরি যোগ করা', 'edit' => 'ক্যাটাগরি এডিট করা', 'delete' => 'ক্যাটাগরি মুছে ফেলা'],
        'inventory' => ['view' => 'ইনভেন্টরি দেখা', 'adjust' => 'স্টক অ্যাডজাস্ট করা'],
        'orders' => ['view' => 'অর্ডার দেখা', 'update' => 'অর্ডার আপডেট করা', 'cancel' => 'অর্ডার বাতিল করা', 'export' => 'অর্ডার এক্সপোর্ট করা'],
        'customers' => ['view' => 'কাস্টমার দেখা'],
        'courier' => ['view' => 'কুরিয়ার দেখা', 'book' => 'কুরিয়ার বুক করা', 'sync' => 'কুরিয়ারের স্ট্যাটাস সিঙ্ক করা'],
        'payments' => ['view' => 'পেমেন্ট দেখা', 'collect' => 'পেমেন্ট আদায় লেখা'],
        'expenses' => ['view' => 'খরচ দেখা', 'create' => 'খরচ যোগ করা', 'edit' => 'খরচ এডিট করা', 'delete' => 'খরচ মুছে ফেলা'],
        'reports' => ['view' => 'রিপোর্ট দেখা', 'export' => 'রিপোর্ট এক্সপোর্ট করা'],
        'settings' => ['view' => 'সেটিংস দেখা', 'edit' => 'সেটিংস এডিট করা'],
        'roles' => ['manage' => 'রোল ও অ্যাডমিন ম্যানেজ করা'],
    ],
];

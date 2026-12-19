<?php

// Display names for the seeded admin permissions (the stored keys never change). Custom permissions show their key.

return [
    'labels' => [
        'dashboard' => ['view' => 'View dashboard'],
        'products' => ['view' => 'View products', 'create' => 'Create products', 'edit' => 'Edit products', 'delete' => 'Delete products'],
        'categories' => ['view' => 'View categories', 'create' => 'Create categories', 'edit' => 'Edit categories', 'delete' => 'Delete categories'],
        'inventory' => ['view' => 'View inventory', 'adjust' => 'Adjust stock'],
        'orders' => ['view' => 'View orders', 'update' => 'Update orders', 'cancel' => 'Cancel orders', 'export' => 'Export orders'],
        'customers' => ['view' => 'View customers'],
        'courier' => ['view' => 'View courier', 'book' => 'Book courier', 'sync' => 'Sync courier status'],
        'payments' => ['view' => 'View payments', 'collect' => 'Record payments'],
        'expenses' => ['view' => 'View expenses', 'create' => 'Create expenses', 'edit' => 'Edit expenses', 'delete' => 'Delete expenses'],
        'reports' => ['view' => 'View reports', 'export' => 'Export reports'],
        'settings' => ['view' => 'View settings', 'edit' => 'Edit settings'],
        'roles' => ['manage' => 'Manage roles & admins'],
    ],
];

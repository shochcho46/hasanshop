<?php

// Product module (en): inventory pages, the adjust modal, stock enums and stock messages.

return [
    'inventory' => 'Inventory',
    'subtitle' => 'Stock levels, low-stock alerts and manual adjustments.',
    'disabled_notice' => 'Stock tracking is switched off for the whole shop, so every product can be ordered without limits.',
    'change_in_settings' => 'Change it in Settings',
    'low_stock' => 'Low stock',
    'out_of_stock' => 'Out of stock',
    'not_tracked' => 'Not tracked',
    'empty_title' => 'No products match',
    'col_product' => 'Product',
    'col_category' => 'Category',
    'col_in_stock' => 'In stock',
    'col_state' => 'State',
    'col_actions' => 'Actions',
    'adjust' => 'Adjust',
    'history' => 'History',

    // Movements page
    'stock_history' => 'Stock history',
    'deleted_badge' => 'deleted',
    'adjust_stock' => 'Adjust stock',
    'back' => 'Back',
    'in_stock_now' => 'In stock now',
    'state' => 'State',
    'sold_all_time' => 'Sold (all time)',
    'no_movements' => 'No stock movements yet',
    'col_date' => 'Date',
    'col_type' => 'Type',
    'col_change' => 'Change',
    'col_stock_after' => 'Stock after',
    'col_reference' => 'Reference',
    'col_note' => 'Note',
    'col_by' => 'By',
    'system' => 'System',
    'reference_types' => [
        'Order' => 'Order',
    ],

    // Adjust modal
    'close' => 'Close',
    'now' => '(now :stock)',
    'quantity_change' => 'Quantity change',
    'quantity_placeholder' => 'e.g. 10 or -3',
    'quantity_help' => 'Positive adds stock, negative removes it. Stock can never go below zero.',
    'type' => 'Type',
    'type_adjustment' => 'Manual adjustment (new stock, damage, loss)',
    'type_correction' => 'Correction (count mistake)',
    'reason' => 'Reason',
    'reason_placeholder' => 'e.g. New shipment from supplier',
    'cancel' => 'Cancel',
    'save' => 'Save',

    // Messages
    'adjusted' => 'Stock for ":name" is now :stock.',
    'quantity_not_zero' => 'Enter a positive number to add stock or a negative number to remove it.',
    'insufficient' => 'Not enough stock for ":name": requested :requested, available :available.',
    'insufficient_id' => 'Not enough stock for product #:id: requested :requested, available :available.',

    // Enum labels
    'availability' => [
        'in_stock' => 'In stock',
        'low_stock' => 'Low stock',
        'out_of_stock' => 'Out of stock',
        'unlimited' => 'Not tracked',
    ],
    'movement' => [
        'initial' => 'Initial stock',
        'adjustment' => 'Manual adjustment',
        'sale' => 'Sale',
        'cancel_restore' => 'Cancelled order restock',
        'return_restock' => 'Returned order restock',
        'correction' => 'Correction',
    ],
];

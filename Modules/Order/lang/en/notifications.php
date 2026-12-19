<?php

/* Order SMS and the new-order e-mail to the shop owner: __('order::notifications.<key>', [], $locale). */

return [
    'sms_placed' => ':store: your order :number (:total) was received. Track it: :url',
    'sms_confirmed' => ':store: your order :number is confirmed. Total :total. Track: :url',
    'sms_shipped' => ':store: your order :number has been shipped. Track: :url',
    'sms_delivered' => ':store: your order :number was delivered. Thank you! Track: :url',
    'sms_cancelled' => ':store: your order :number was cancelled. Track: :url',
    'sms_returned' => ':store: your order :number was marked returned. Track: :url',

    'mail_subject' => 'New order :number · :total',
    'mail_greeting' => 'New order on :store',
    'mail_placed_by' => 'Order :number was placed by :name (:phone).',
    'mail_payment' => 'Payment: :method. Total: :total (delivery :fee).',
    'mail_line' => '• :name × :qty = :total',
    'mail_action' => 'Open the order',
];

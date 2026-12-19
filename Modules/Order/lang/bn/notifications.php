<?php

/* অর্ডারের এসএমএস ও দোকান মালিকের কাছে নতুন অর্ডারের ই-মেইল। */

return [
    'sms_placed' => ':store: আপনার অর্ডার :number (:total) গ্রহণ করা হয়েছে। ট্র্যাক করুন: :url',
    'sms_confirmed' => ':store: আপনার অর্ডার :number কনফার্ম হয়েছে। মোট :total। ট্র্যাক: :url',
    'sms_shipped' => ':store: আপনার অর্ডার :number পাঠানো হয়েছে। ট্র্যাক: :url',
    'sms_delivered' => ':store: আপনার অর্ডার :number ডেলিভারি হয়েছে। ধন্যবাদ! ট্র্যাক: :url',
    'sms_cancelled' => ':store: আপনার অর্ডার :number বাতিল করা হয়েছে। ট্র্যাক: :url',
    'sms_returned' => ':store: আপনার অর্ডার :number ফেরত হিসেবে চিহ্নিত হয়েছে। ট্র্যাক: :url',

    'mail_subject' => 'নতুন অর্ডার :number · :total',
    'mail_greeting' => ':store-এ নতুন অর্ডার',
    'mail_placed_by' => ':name (:phone) অর্ডার :number করেছেন।',
    'mail_payment' => 'পেমেন্ট: :method। মোট: :total (ডেলিভারি :fee)।',
    'mail_line' => '• :name × :qty = :total',
    'mail_action' => 'অর্ডারটি খুলুন',
];

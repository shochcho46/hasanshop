<?php

/*
| Generic API error messages (bootstrap/app.php exception renderer). The locale follows
| the Accept-Language header (App\Http\Middleware\SetApiLocale).
*/

return [
    'validation_failed' => 'দেওয়া তথ্যে ভুল আছে',
    'unauthenticated' => 'অনুগ্রহ করে আগে লগইন করুন।',
    'unauthorized' => 'এই কাজের অনুমতি আপনার নেই।',
    'not_found' => 'খুঁজে পাওয়া যায়নি।',
    'method_not_allowed' => 'এই পদ্ধতিতে অনুরোধ গ্রহণযোগ্য নয়।',
    'too_many_requests' => 'অনেক বেশি অনুরোধ এসেছে। একটু পরে আবার চেষ্টা করুন।',
    'request_failed' => 'অনুরোধটি প্রক্রিয়া করা যায়নি।',
    'server_error' => 'সার্ভারে সমস্যা হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।',
];

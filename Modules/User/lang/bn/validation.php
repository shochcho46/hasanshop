<?php

// User module Form Request messages and attribute names (validation rules use lang/*/validation.php).

return [
    'attributes' => [
        'recipient_name' => 'প্রাপকের নাম',
        'mobile_number' => 'মোবাইল নম্বর',
        'address' => 'ঠিকানা',
        'new_mobile_number' => 'নতুন মোবাইল নম্বর',
        'mobile_or_email' => 'মোবাইল নম্বর বা ইমেইল',
    ],
    'current_password_incorrect' => 'আপনার বর্তমান পাসওয়ার্ডটি সঠিক নয়।',
    'password_different' => 'নতুন পাসওয়ার্ডটি বর্তমান পাসওয়ার্ড থেকে আলাদা হতে হবে।',
    'login_identifier_required' => 'আপনার মোবাইল নম্বর বা ইমেইল দিন।',
    'phone_required' => 'মোবাইল নম্বর দিতে হবে।',
    'phone_unique' => 'এই মোবাইল নম্বরে আগেই একটি অ্যাকাউন্ট আছে। অনুগ্রহ করে লগ ইন করুন।',
    'email_unique' => 'এই ইমেইলে আগেই একটি অ্যাকাউন্ট আছে।',
    'code_format' => 'আমাদের পাঠানো ৬ সংখ্যার কোডটি দিন।',
    'bd_mobile' => 'সঠিক বাংলাদেশি মোবাইল নম্বর দিন (01XXXXXXXXX)।',
];

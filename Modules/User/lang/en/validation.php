<?php

// User module Form Request messages and attribute names (validation rules use lang/*/validation.php).

return [
    'attributes' => [
        'recipient_name' => 'recipient name',
        'mobile_number' => 'mobile number',
        'address' => 'address',
        'new_mobile_number' => 'new mobile number',
        'mobile_or_email' => 'mobile number or email',
    ],
    'current_password_incorrect' => 'Your current password is incorrect.',
    'password_different' => 'The new password must be different from the current one.',
    'login_identifier_required' => 'Enter your mobile number or email.',
    'phone_required' => 'The mobile number is required.',
    'phone_unique' => 'An account with this mobile number already exists. Please log in.',
    'email_unique' => 'An account with this email already exists.',
    'code_format' => 'Enter the 6-digit code we sent you.',
    'bd_mobile' => 'Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).',
];

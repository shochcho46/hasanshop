<?php

/*
| Generic API error messages (bootstrap/app.php exception renderer). The locale follows
| the Accept-Language header (App\Http\Middleware\SetApiLocale).
*/

return [
    'validation_failed' => 'Validation failed',
    'unauthenticated' => 'Unauthenticated.',
    'unauthorized' => 'This action is unauthorized.',
    'not_found' => 'Resource not found.',
    'method_not_allowed' => 'Method not allowed.',
    'too_many_requests' => 'Too many requests. Please slow down.',
    'request_failed' => 'Request could not be processed.',
    'server_error' => 'Server error. Please try again later.',
];

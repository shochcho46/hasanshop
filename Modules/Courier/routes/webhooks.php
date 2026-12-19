<?php

use Illuminate\Support\Facades\Route;
use Modules\Courier\Http\Controllers\Webhook\SteadfastWebhookController;

// Loaded with the "api" middleware group (stateless, no CSRF). The bearer token is checked in the controller.
Route::post('webhooks/steadfast', SteadfastWebhookController::class)
    ->middleware('throttle:courier-webhook')
    ->name('webhooks.steadfast');

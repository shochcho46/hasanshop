<?php

namespace Modules\Cart\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Cart\Listeners\MergeGuestCartOnLogin;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Laravel discovers listeners only in the application's own event service provider, so the
     * module's listeners are listed here.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        Login::class => [MergeGuestCartOnLogin::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     */
    protected function configureEmailVerification(): void {}
}

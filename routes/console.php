<?php

// Scheduled tasks are registered by the modules themselves:
//   cart:prune    daily at 03:30   (Cart module: deletes expired guest carts)
//   courier:sync  every 30 minutes (Courier module: refreshes Steadfast statuses)
// Run `php artisan schedule:list` to see them.

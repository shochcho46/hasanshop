<?php

namespace Modules\Cart\Console;

use Illuminate\Console\Command;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;

class PruneCartsCommand extends Command
{
    protected $signature = 'cart:prune {--days='.Cart::GUEST_LIFETIME_DAYS.' : Delete guest carts with no activity for this many days}';

    protected $description = 'Delete abandoned guest carts (customer carts are kept)';

    public function handle(CartService $carts): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('--days must be at least 1.');

            return self::INVALID;
        }

        $deleted = $carts->pruneGuestCarts($days);
        $this->info("Deleted {$deleted} guest cart(s) inactive for more than {$days} day(s).");

        return self::SUCCESS;
    }
}

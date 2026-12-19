<?php

namespace Modules\Storefront\View\Composers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Modules\Product\Services\CatalogService;
use Throwable;

/** Product suggestions for the empty-cart state of cart::index (featured first, else the newest). */
class CartSuggestionsComposer
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function compose(View $view): void
    {
        $summary = $view->getData()['summary'] ?? null;

        if ($summary === null || ! $summary->isEmpty()) {
            $view->with('suggestions', new Collection);

            return;
        }

        try {
            $suggestions = $this->catalog->featured(4);
            $suggestions = $suggestions->isNotEmpty() ? $suggestions : $this->catalog->latest(4);
        } catch (Throwable $e) {
            report($e);
            $suggestions = new Collection;
        }

        $view->with('suggestions', $suggestions);
    }
}

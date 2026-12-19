<?php

namespace Modules\Product\Providers;

use Modules\Category\Models\Category;
use Modules\Product\Models\Product;
use Modules\Product\Services\CatalogService;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\PricingService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ProductServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Product';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'product';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(PricingService::class);
        $this->app->scoped(InventoryService::class);
        $this->app->scoped(CatalogService::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Bust the cached home sections whenever a product or category changes.
        $flush = fn () => $this->app->make(CatalogService::class)->flushCache();

        foreach ([Product::class, Category::class] as $model) {
            $model::saved($flush);
            $model::deleted($flush);
            $model::restored($flush);
        }
    }
}

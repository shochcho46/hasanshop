<?php

namespace Modules\Category\Providers;

use Modules\Category\Services\CategoryService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CategoryServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Category';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'category';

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

        $this->app->scoped(CategoryService::class);
    }
}

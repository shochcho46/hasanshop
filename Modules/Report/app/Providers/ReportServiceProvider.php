<?php

namespace Modules\Report\Providers;

use Modules\Report\Services\CsvExporter;
use Modules\Report\Services\ExpenseService;
use Modules\Report\Services\ReportService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class ReportServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Report';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'report';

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

        $this->app->scoped(ReportService::class);
        $this->app->scoped(ExpenseService::class);
        $this->app->singleton(CsvExporter::class);
    }
}

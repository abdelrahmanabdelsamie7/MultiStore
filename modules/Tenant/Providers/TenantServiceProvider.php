<?php

namespace Modules\Tenant\Providers;

use App\Providers\AppServiceProvider;
use Modules\Tenant\Contracts\TenantRepositoryInterface;
use Modules\Tenant\Repositories\TenantRepository;
use Modules\Tenant\Services\TenantService;

class TenantServiceProvider extends AppServiceProvider
{
    protected string $moduleName = 'Tenant';

    public function register(): void
    {
        parent::register();

        $this->app->bind(
            TenantRepositoryInterface::class,
            TenantRepository::class
        );

        $this->app->singleton(TenantService::class, function ($app) {
            return new TenantService(
                $app->make(TenantRepositoryInterface::class)
            );
        });
    }

    public function boot(): void
    {
        parent::boot();
    }
}

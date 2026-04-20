<?php

namespace Modules\Store\Providers;

use App\Providers\AppServiceProvider;
use Modules\Store\Contracts\StoreRepositoryInterface;
use Modules\Store\Repositories\StoreRepository;

class StoreServiceProvider extends AppServiceProvider
{
    protected string $moduleName = 'Store';

    public function boot(): void
    {
        parent::boot();

        $this->app->bind(
            StoreRepositoryInterface::class,
            StoreRepository::class
        );

        // تسجيل الـ Observers
        // \Modules\Store\Models\Store::observe(
        //     \Modules\Store\Observers\StoreObserver::class
        // );
    }
}

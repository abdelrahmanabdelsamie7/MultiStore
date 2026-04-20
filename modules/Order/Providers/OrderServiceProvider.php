<?php

namespace Modules\Order\Providers;

use App\Providers\AppServiceProvider;

use Modules\Order\Contracts\OrderRepositoryInterface;
use Modules\Order\Repositories\OrderRepository;


class OrderServiceProvider extends AppServiceProvider
{
    protected string $moduleName = 'Order';

    public function boot(): void
    {
        parent::boot();

        $this->app->bind(
            OrderRepositoryInterface::class,
            OrderRepository::class
        );

        // تسجيل الـ Observers
        // \Modules\Order\Models\Order::observe(
        //     \Modules\Order\Observers\OrderObserver::class
        // );
    }
}

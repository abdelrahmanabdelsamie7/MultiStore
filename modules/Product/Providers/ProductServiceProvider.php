<?php


namespace Modules\Product\Providers;

use App\Providers\AppServiceProvider;
use Modules\Product\Contracts\ProductRepositoryInterface;
use Modules\Product\Repositories\ProductRepository;

class ProductServiceProvider extends AppServiceProvider
{
    protected string $moduleName = 'Product';

    public function boot(): void
    {
        parent::boot();

        $this->app->bind(
            ProductRepositoryInterface::class,
            ProductRepository::class
        );
    }
}

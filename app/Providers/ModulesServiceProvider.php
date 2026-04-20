<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ModulesServiceProvider extends ServiceProvider
{
    protected array $modules = [
        // ✅ Priority أصغر = يشتغل الأول
        'Core' => [
            'priority' => 10,
            'migrations' => true,
            'routes' => true,
            // 'provider' => \Modules\Core\Providers\CoreServiceProvider::class,
        ],
        'User' => [
            'priority' => 20,
            'migrations' => true,
            'routes' => true,
            'provider' => \Modules\User\Providers\UserServiceProvider::class,
        ],
        'Tenant' => [
            'priority' => 30,
            'migrations' => true,
            'routes' => true,
            'provider' => \Modules\Tenant\Providers\TenantServiceProvider::class,
        ],
        'Store' => [
            'priority' => 40,
            'migrations' => true,
            'routes' => true,
            'provider' => \Modules\Store\Providers\StoreServiceProvider::class,
        ],
        'Product' => [
            'priority' => 50,
            'migrations' => true,
            'routes' => true,
            'provider' => \Modules\Product\Providers\ProductServiceProvider::class,
        ],
        'Order' => [
            'priority' => 60,
            'migrations' => true,
            'routes' => true,
            'provider' => \Modules\Order\Providers\OrderServiceProvider::class,
        ],

    ];

    public function boot(): void
    {
        $sortedModules = collect($this->modules)
            ->sortBy('priority')
            ->toArray();

        foreach ($sortedModules as $moduleName => $config) {
            // ✅ 1. Register Module Service Provider (لـ Binding)
            if (isset($config['provider']) && class_exists($config['provider'])) {
                $this->app->register($config['provider']);
            }

            // ✅ 2. Load Module Resources
            $this->loadModule($moduleName, $config);
        }
    }

    protected function loadModule(string $module, array $config): void
    {
        $modulePath = base_path("Modules/{$module}");

        // ✅ Load Migrations
        if ($config['migrations'] ?? true) {
            $migrationPath = "{$modulePath}/Database/Migrations";
            if (is_dir($migrationPath)) {
                $this->loadMigrationsFrom($migrationPath);
            }
        }

        // ✅ Load Routes
        if ($config['routes'] ?? true) {
            $routesPath = "{$modulePath}/Routes";
            if (file_exists("{$routesPath}/api.php")) {
                $this->loadRoutesFrom("{$routesPath}/api.php");
            }
            if (file_exists("{$routesPath}/web.php")) {
                $this->loadRoutesFrom("{$routesPath}/web.php");
            }
        }

        // ✅ Load Config
        $configPath = "{$modulePath}/Config/config.php";
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, strtolower($module));
        }
    }
}

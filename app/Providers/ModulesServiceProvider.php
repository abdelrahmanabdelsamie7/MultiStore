<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class ModulesServiceProvider extends ServiceProvider
{
    protected array $modules = [
        'Core' => [
            'priority' => 10,
            'migrations' => true,
            'routes' => true,
        ],
        'Tenant' => [
            'priority' => 20,
            'migrations' => true,
            'routes' => true,
        ],
        'Store' => [
            'priority' => 30,
            'migrations' => true,
            'routes' => true,
        ],
        'Product' => [
            'priority' => 40,
            'migrations' => true,
            'routes' => true,
        ],
        'Order' => [
            'priority' => 50,
            'migrations' => true,
            'routes' => true,
        ],
        'Payment' => [
            'priority' => 60,
            'migrations' => true,
            'routes' => true,
        ],
    ];

    public function boot(): void
    {
        $sortedModules = collect($this->modules)
            ->sortBy('priority')
            ->keys()
            ->toArray();
        foreach ($sortedModules as $module) {
            $this->loadModule($module);
        }
    }

    protected function loadModule(string $module): void
    {
        $modulePath = base_path("Modules/{$module}");
        if ($this->modules[$module]['migrations'] ?? true) {
            $migrationPath = "{$modulePath}/Database/Migrations";
            if (is_dir($migrationPath)) {
                $this->loadMigrationsFrom($migrationPath);
            }
        }

        if ($this->modules[$module]['routes'] ?? true) {
            $routesPath = "{$modulePath}/Routes";
            if (file_exists("{$routesPath}/api.php")) {
                $this->loadRoutesFrom("{$routesPath}/api.php");
            }
            if (file_exists("{$routesPath}/web.php")) {
                $this->loadRoutesFrom("{$routesPath}/web.php");
            }
        }

        $configPath = "{$modulePath}/Config/config.php";
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, strtolower($module));
        }
    }
}
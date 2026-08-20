<?php

namespace ME\ProductionTrace;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class ProductionTraceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
        if (file_exists(__DIR__ . '/routes/api.php')) {
            $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        }
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'production-trace');
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        $this->mergeSidebar();
        $this->mergePermissions();
    }

    public function register(): void
    {
        if (file_exists(__DIR__ . '/Config/config.php')) {
            $this->mergeConfigFrom(__DIR__ . '/Config/config.php', 'production-trace');
        }
    }

    private function mergeSidebar(): void
    {
        if (! file_exists($sidebar = __DIR__ . '/Config/sidebar.php')) {
            return;
        }

        // Sidebar entries are a numeric array — must array_merge, not mergeConfigFrom.
        Config::set('sidebar', array_merge(
            config('sidebar', []),
            require $sidebar
        ));
    }

    private function mergePermissions(): void
    {
        if (! file_exists($file = __DIR__ . '/Config/permission.php')) {
            return;
        }

        $tracePermissions = require $file;
        $main = config('permission', []);
        $main['modules'] = $main['modules'] ?? [];

        // The host's config/permission.php nests every group under a top-level
        // 'modules' key — both the Roles Setup screen and hasChildPermission()/
        // hasPermission() read it from there (mirrors production-sfl's
        // ProductionSflServiceProvider::mergePermissions()).
        foreach ($tracePermissions as $group => $modules) {
            $main['modules'][$group] = $modules;
        }

        Config::set('permission', $main);
    }
}

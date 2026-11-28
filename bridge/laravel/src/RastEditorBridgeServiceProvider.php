<?php

declare(strict_types=1);

namespace RastEditor\Bridge;

use Illuminate\Support\ServiceProvider;

class RastEditorBridgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rasteditor.php', 'rasteditor');

        $this->app->singleton(Client::class, function () {
            return new Client(
                (string) config('rasteditor.base_url'),
                (string) config('rasteditor.secret'),
                (int) config('rasteditor.timeout', 15)
            );
        });

        $this->app->alias(Client::class, 'rasteditor');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'rasteditor');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/rasteditor.php' => config_path('rasteditor.php'),
            ], 'rasteditor-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/rasteditor'),
            ], 'rasteditor-views');
        }
    }
}

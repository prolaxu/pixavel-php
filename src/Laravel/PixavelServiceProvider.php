<?php

namespace Pixavel\Laravel;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pixavel\Pixavel;
use Throwable;

class PixavelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config.php', 'pixavel');

        $this->app->singleton(Pixavel::class, fn ($app) => (new Pixavel(
            $app->make(...),
            // Loud while developing; in production the rest of the app stays open.
            fn (Throwable $e) => $app['config']['app.debug'] ? throw $e : report($e),
        ))->register(...$app['config']['pixavel.pages']));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/config.php' => config_path('pixavel.php')], 'pixavel-config');
            $this->commands([Commands\MakePage::class, Commands\CheckPages::class]);
        }

        Route::prefix(config('pixavel.prefix'))->middleware(config('pixavel.middleware'))
            ->group(fn () => $this->loadRoutesFrom(__DIR__.'/routes.php'));
    }
}

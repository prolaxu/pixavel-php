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

        $this->app->singleton(Pixavel::class, function ($app) {
            $pixavel = new Pixavel(
                $app->make(...),
                // Loud while developing; in production the rest of the app stays open.
                fn (Throwable $e) => $app['config']['app.debug'] ? throw $e : report($e),
            );
            if (($live = Live::fromConfig($app['config'])) !== null) {
                $pixavel->live($live->forApp(), $live->tell(...));
            }

            // One word can also be the name of a whole file of texts, such as `auth`.
            $pixavel->translate(fn (string $text) => is_string($own = $app['translator']->get($text)) ? $own : $text);

            return $pixavel->register(...$app['config']['pixavel.pages']);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/config.php' => config_path('pixavel.php')], 'pixavel-config');
            $this->commands([Commands\MakePage::class, Commands\CheckPages::class, Commands\TellChanged::class, Commands\WriteTexts::class, Commands\Preview::class]);
        }

        // For your API as well, so that what it says is in the same language as the pages.
        Route::aliasMiddleware('pixavel.language', UseLanguage::class);

        Route::prefix(config('pixavel.prefix'))->middleware([...(array) config('pixavel.middleware'), UseLanguage::class])
            ->group(fn () => $this->loadRoutesFrom(__DIR__.'/routes.php'));
    }
}

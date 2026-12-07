<?php

namespace Askeva\WhatsApp;

use Illuminate\Support\ServiceProvider;

class AskEvaServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/askeva.php', 'askeva');

        $this->app->singleton('askeva', function ($app) {
            return new AskEvaClient(
                config('askeva.base_url'),
                config('askeva.token')
            );
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/webhooks.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'askeva');

        if (config('askeva.config_ui.enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/askeva.php' => config_path('askeva.php'),
            ], 'askeva-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'askeva-migrations');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/askeva'),
            ], 'askeva-views');
        }
    }
}

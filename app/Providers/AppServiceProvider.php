<?php

namespace App\Providers;

use App\User;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;
use Illuminate\Support\Facades\URL; /*newly added line*/


class AppServiceProvider extends ServiceProvider
{
    /** 
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->loadViewsFrom(resource_path('views/vendor/ticketit'), 'ticketit');

        // Web requests keep their database connection open between pages.
        // Console commands (scheduler, queue) open and close their own.
        // Skipped while the config is being cached, or "off" would be saved for the website too.
        if ($this->app->runningInConsole() && !in_array('config:cache', $_SERVER['argv'] ?? [], true) && !in_array('optimize', $_SERVER['argv'] ?? [], true)) {
            foreach (array_keys((array) config('database.connections')) as $name) {
                if (config("database.connections.$name.driver") === 'pgsql') {
                    config(["database.connections.$name.options." . \PDO::ATTR_PERSISTENT => false]);
                }
            }
        }

    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(UrlGenerator $url)
    {
        Cashier::useCustomerModel(User::class);

        // Handle URL scheme based on environment
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
        // Don't force any scheme in development to allow both HTTP and HTTPS
    }
}

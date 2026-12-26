<?php

namespace Shiplico\Laravel;

use GuzzleHttp\Client;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Shiplico\Laravel\Http\WebhookController;
use Shiplico\ShiplicoClient;

final class ShiplicoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/shiplico.php', 'shiplico');

        $this->app->singleton(ShiplicoClient::class, function (Application $app) {
            $config = $app->make('config')->get('shiplico');
            if (! $config['key']) {
                throw new InvalidArgumentException('Set SHIPLICO_KEY in the environment.');
            }

            return new ShiplicoClient(
                $config['key'],
                $config['locale'],
                $config['max_retries'],
                $app->bound('shiplico.http') ? $app->make('shiplico.http') : new Client(['timeout' => 30]),
            );
        });

        $this->app->singleton(DeliveryModes::class, fn (Application $app) => new DeliveryModes(
            $app->make(ShiplicoClient::class),
            $app->make('cache')->store($app->make('config')->get('shiplico.webhook.store')),
        ));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/shiplico.php' => $this->app->configPath('shiplico.php')], 'shiplico-config');

        // Without the "web" group, so the route asks for no CSRF token.
        $path = $this->app->make('config')->get('shiplico.webhook.path');
        if ($path && ! $this->app->routesAreCached()) {
            Route::post($path, WebhookController::class)->name('shiplico.webhook');
        }
    }
}

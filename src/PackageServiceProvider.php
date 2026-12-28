<?php

declare(strict_types=1);

namespace Igne\NovaAuth;

use Illuminate\Support\ServiceProvider;

/**
 * The package's own config and translations, and their publishing.
 */
final class PackageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->path('config/igne-nova-auth.php'), 'igne-nova-auth');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom($this->path('lang'), 'igne-nova-auth');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            $this->path('config/igne-nova-auth.php') => $this->app->configPath('igne-nova-auth.php'),
        ], 'igne-nova-auth-config');

        $this->publishes([
            $this->path('lang') => $this->app->langPath('vendor/igne-nova-auth'),
        ], 'igne-nova-auth-lang');
    }

    private function path(string $path): string
    {
        return \dirname(__DIR__).'/'.$path;
    }
}

<?php

declare(strict_types=1);

namespace Igne\NovaAuth;

use Illuminate\Support\ServiceProvider;

/**
 * Builds the package from its providers: one for the package itself and one
 * per feature. Every feature is opt-in per project or can be turned off in
 * config/igne-nova-auth.php, and the app's own Nova setup wins: its
 * NovaServiceProvider boots after these.
 */
final class IgneNovaAuthServiceProvider extends ServiceProvider
{
    /**
     * In this order: the package's config is merged before the features read it.
     *
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        PackageServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }
}

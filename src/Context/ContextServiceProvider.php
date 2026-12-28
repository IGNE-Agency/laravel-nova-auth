<?php

declare(strict_types=1);

namespace Igne\NovaAuth\Context;

use Igne\Auth\Contexts\Contexts;
use Illuminate\Support\ServiceProvider;

/**
 * Adds the Nova context to laravel-auth's contexts.
 */
final class ContextServiceProvider extends ServiceProvider
{
    public function boot(Contexts $contexts): void
    {
        // In boot() itself, not once the app booted: laravel-auth checks the
        // contexts, and that no configured one is named "nova", then.
        $contexts->extend(NovaContext::NAME, fn () => $this->app->make(NovaContext::class)->make(), NovaContext::matches(...));
    }
}

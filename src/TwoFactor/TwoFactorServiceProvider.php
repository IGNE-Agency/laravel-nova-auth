<?php

declare(strict_types=1);

namespace Igne\NovaAuth\TwoFactor;

use Igne\Auth\TwoFactor\TwoFactorEnforcement;
use Igne\NovaAuth\TwoFactor\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\TwoFactorConfirmedResponse;
use Laravel\Fortify\Contracts\TwoFactorDisabledResponse;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Http\Controllers\Fortify\TwoFactorAuthenticatedSessionController as NovaTwoFactorAuthenticatedSessionController;
use Laravel\Nova\Nova;
use Laravel\Octane\Events\RequestTerminated;

/**
 * Lets Nova's own screens handle laravel-auth's two-factor authentication:
 * its login, challenge and User Security page stay reachable, and a Nova
 * request that needs two-factor authentication goes to them.
 */
final class TwoFactorServiceProvider extends ServiceProvider
{
    public function boot(TwoFactorEnforcement $enforcement): void
    {
        $this->app->bind(NovaTwoFactorAuthenticatedSessionController::class, TwoFactorAuthenticatedSessionController::class);

        $enforcement->except(...$this->exemptions());
        $enforcement->exceptSetup(...$this->setupExemptions());
        $enforcement->respondUsing($this->app->make(NovaTwoFactorResponder::class));

        $this->reloadUserSecurityAfterTwoFactorChange();
        $this->hideChromeDuringTwoFactorSetup();

        // Nova registers its routes once the app booted.
        $this->app->booted(function (): void {
            $this->registerPasswordConfirmationRoute();
        });
    }

    /**
     * @return list<string>
     */
    private function exemptions(): array
    {
        return [
            'nova.pages.login',
            'nova.login',
            'nova.logout',
            'nova.two-factor.login',
            $this->novaPath('user-security/two-factor-challenge'),
            'nova.pages.password.email',
            'nova.password.email',
            'nova.pages.password.reset',
            'nova.password.reset',
            'nova-api/scripts/*',
            'nova-api/styles/*',
        ];
    }

    /**
     * Nova's notifications load on every page, so they skip the setup check
     * too.
     *
     * @return list<string>
     */
    private function setupExemptions(): array
    {
        return [
            'nova.pages.user-security',
            $this->novaPath('user-security'),
            $this->novaPath('user-security/*'),
            'nova-api/nova-notifications',
            'nova-api/nova-notifications/*',
        ];
    }

    /**
     * Nova's User Security page shares these responses with the API, and
     * extend() also wraps the ones the app binds.
     */
    private function reloadUserSecurityAfterTwoFactorChange(): void
    {
        foreach ([TwoFactorConfirmedResponse::class, TwoFactorDisabledResponse::class] as $contract) {
            $this->app->extend($contract, static fn (Responsable $response): ReloadUserSecurityAfterTwoFactorChange => new ReloadUserSecurityAfterTwoFactorChange($response));
        }
    }

    /**
     * The setting is read on every Nova request, so a changed config applies
     * at once. Nova's settings are put back after every request, for Octane.
     */
    private function hideChromeDuringTwoFactorSetup(): void
    {
        $hideChrome = $this->app->make(HideChromeDuringTwoFactorSetup::class);
        $config = $this->app->make(Repository::class);

        // Nova syncs Fortify's config in its own serving listener, which the
        // app's providers register while they boot; this one runs after it.
        $this->app->booted(static function () use ($hideChrome, $config): void {
            Nova::serving(static function (ServingNova $event) use ($hideChrome, $config): void {
                if ($config->get('igne-nova-auth.two_factor.hide_chrome_during_setup', true) === true) {
                    $hideChrome->apply($event->request);
                }
            });
        });

        $restore = static fn () => $hideChrome->restore();
        $events = $this->app->make(Dispatcher::class);
        $events->listen(RequestHandled::class, $restore);

        if (class_exists(RequestTerminated::class)) {
            $events->listen(RequestTerminated::class, $restore);
        }
    }

    /**
     * Nova sends an Inertia request with a lapsed password confirmation to
     * the route named "password.confirm". Without a frontend that defines it,
     * that route redirects to Nova's own confirmation page.
     */
    private function registerPasswordConfirmationRoute(): void
    {
        if ($this->app instanceof CachesRoutes && $this->app->routesAreCached()) {
            return;
        }

        $router = $this->app->make(Router::class);
        $routes = $router->getRoutes();
        $routes->refreshNameLookups();

        if ($routes->hasNamedRoute('password.confirm')) {
            return;
        }

        $router->redirect('user/confirm-password', Nova::url('/user-security/confirm-password'))->name('password.confirm');

        $routes->refreshNameLookups();
    }

    private function novaPath(string $uri): string
    {
        return ltrim(trim(Nova::path(), '/').'/'.$uri, '/');
    }
}

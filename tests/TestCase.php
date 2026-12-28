<?php

declare(strict_types=1);

namespace Igne\NovaAuth\Tests;

use Igne\Auth\AuthenticationServiceProvider;
use Igne\Auth\Contexts\Contexts;
use Igne\Auth\TwoFactor\DeviceTrust;
use Igne\NovaAuth\IgneNovaAuthServiceProvider;
use Igne\NovaAuth\Tests\Fixtures\Nova\NovaServiceProvider;
use Igne\NovaAuth\Tests\Fixtures\User;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaCoreServiceProvider;
use Laravel\Nova\Testing\Concerns\InteractsWithNova;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Laravel\Sanctum\Sanctum;
use Laravel\Sanctum\SanctumServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use PragmaRX\Google2FA\Google2FA;
use ReflectionClass;

/**
 * Runs the package on a bare Testbench app with laravel-auth, Fortify,
 * Sanctum, Nova and a fixture Nova setup, in the provider order of a real
 * app: the packages register first, the app's NovaServiceProvider last.
 */
abstract class TestCase extends Orchestra
{
    use InteractsWithNova;

    protected function setUp(): void
    {
        parent::setUp();

        // Nova's assets are not built in the package, so the layout renders without them.
        $this->withoutMix();
    }

    /**
     * Nova keeps its registrations in static properties, which outlive the
     * test's app. Only Octane flushes them in a real app.
     */
    protected function tearDown(): void
    {
        Nova::flushState();

        parent::tearDown();
    }

    /**
     * @param  Application  $app
     * @return list<class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [
            AuthenticationServiceProvider::class,
            IgneNovaAuthServiceProvider::class,
            FortifyServiceProvider::class,
            SanctumServiceProvider::class,
            InertiaServiceProvider::class,
            NovaCoreServiceProvider::class,
            NovaServiceProvider::class,
        ];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        tap($app->make(Repository::class), static function (Repository $config): void {
            $config->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
            $config->set('app.locale', 'en');
            $config->set('app.fallback_locale', 'en');
            $config->set('app.timezone', 'UTC');
            $config->set('auth.providers.users.model', User::class);
            $config->set('auth.timebox_duration', 0);
            // Tests that enforce two-factor authentication switch it on.
            $config->set('authentication.contexts.default.features.two_factor.required', false);
            $config->set('cache.default', 'array');
            $config->set('database.default', 'testing');
            $config->set('database.connections.testing', [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            $config->set('fortify.views', false);
            // The app's own Fortify features, which hold outside Nova's routes.
            $config->set('fortify.features', [
                Features::resetPasswords(),
                Features::updatePasswords(),
                Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
            ]);
            $config->set('hashing.bcrypt.rounds', 4);
            $config->set('mail.default', 'array');
            $config->set('queue.default', 'sync');
            $config->set('session.driver', 'array');
            $config->set('sanctum.stateful', ['localhost']);
        });

        $kernel = $app->make(Kernel::class);

        if ($kernel instanceof HttpKernel) {
            $kernel->prependMiddlewareToGroup('api', EnsureFrontendRequestsAreStateful::class);
        }
    }

    /**
     * The fixture users, laravel-auth's tables, Sanctum's tokens and Nova's
     * action events and notifications.
     */
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadMigrationsFrom(self::packagePath(AuthenticationServiceProvider::class, 2).'/database/migrations');
        $this->loadMigrationsFrom(self::packagePath(Sanctum::class, 2).'/database/migrations');
        $this->loadMigrationsFrom(self::packagePath(Nova::class, 2).'/database/migrations');
    }

    /**
     * Get the URL of a Nova route without a name, on Nova's domain.
     */
    protected function novaUrl(string $path): string
    {
        return Str::beforeLast(route('nova.pages.login'), '/login').$path;
    }

    /**
     * Get the URL of a Nova API route, on Nova's domain.
     */
    protected function novaApiUrl(string $path): string
    {
        return Str::beforeLast(route('nova.pages.login'), Nova::path().'/login').'/nova-api'.$path;
    }

    /**
     * Trust the test's cookie session for the user, as passing the two-factor
     * challenge in it does. The testing session store keeps it for the next
     * requests.
     */
    protected function trustTwoFactorSession(User $user): void
    {
        $request = Request::create('/');
        $request->setLaravelSession($this->app->make('session.store'));
        $contexts = $this->app->make(Contexts::class);

        // The flag is kept per context, and Nova's routes run in Nova's.
        $contexts->use('nova');
        $this->app->make(DeviceTrust::class)->trustSession($request, $user);
        $contexts->use(null);
    }

    /**
     * Forget the users the guards resolved, as the next request in a fresh
     * process would.
     */
    protected function forgetAuthenticatedUsers(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /**
     * Get a valid code from the user's authenticator app. Fortify accepts each
     * code once, so a second code in a test takes the next period's.
     */
    protected function twoFactorCode(User $user, int $periodsAhead = 0): string
    {
        $google2fa = new Google2FA;

        return $google2fa->oathTotp(
            Fortify::currentEncrypter()->decrypt((string) $user->two_factor_secret),
            $google2fa->getTimestamp() + $periodsAhead,
        );
    }

    /**
     * @param  class-string  $class
     */
    private static function packagePath(string $class, int $levels): string
    {
        return \dirname((string) (new ReflectionClass($class))->getFileName(), $levels);
    }
}

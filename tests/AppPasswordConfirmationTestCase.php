<?php

declare(strict_types=1);

namespace Igne\NovaAuth\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;

/**
 * An app with its own route named "password.confirm", defined before the
 * app boots, as the app's route files are.
 */
abstract class AppPasswordConfirmationTestCase extends TestCase
{
    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app->make(Router::class)->get('confirm-password', static fn (): string => 'The page of the app')->name('password.confirm');
    }
}

<?php

declare(strict_types=1);

namespace Igne\NovaAuth\Tests;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;

/**
 * Runs Nova on the root path, which its routes and the package's exemptions
 * take while the app boots.
 */
abstract class NovaAtRootTestCase extends TestCase
{
    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app->make(Repository::class)->set('nova.path', '/');
    }
}

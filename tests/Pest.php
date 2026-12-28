<?php

declare(strict_types=1);

use Igne\NovaAuth\Tests\AppPasswordConfirmationTestCase;
use Igne\NovaAuth\Tests\NovaAtRootTestCase;
use Igne\NovaAuth\Tests\TestCase;

pest()->extend(TestCase::class)->in('Actions', 'Context', 'Login', 'Passwords', 'TwoFactor', 'IgneNovaAuthServiceProviderTest.php');
pest()->extend(NovaAtRootTestCase::class)->in('NovaAtRoot');
pest()->extend(AppPasswordConfirmationTestCase::class)->in('AppPasswordConfirmation');

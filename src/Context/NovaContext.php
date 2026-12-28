<?php

declare(strict_types=1);

namespace Igne\NovaAuth\Context;

use Igne\Auth\Contexts\Context;
use Igne\Auth\Contexts\Contexts;
use Igne\Auth\Feature;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Laravel\Nova\Nova;
use Laravel\Nova\Util;

/**
 * Nova as an authentication context, on Nova's path, guard and password
 * broker. Nova sets up Fortify itself, so the context never changes
 * Fortify's config on Nova's routes.
 */
final readonly class NovaContext
{
    public const string NAME = 'nova';

    public function __construct(
        private Repository $config,
        private Contexts $contexts,
    ) {}

    public function make(): Context
    {
        $passwordBroker = $this->config->get('nova.passwords');

        return Context::fromConfig(self::NAME, [
            'prefix' => Nova::path(),
            'session_guard' => Util::userGuard(),
            'api_guard' => Util::userGuard(),
            'password_broker' => \is_string($passwordBroker) ? $passwordBroker : null,
            'features' => $this->features(),
            'mail_links' => $this->config->get('igne-nova-auth.context.mail_links', []),
        ], $this->contexts->default()->featureOptions, false);
    }

    /**
     * Nova's routes all run in one of Nova's middleware groups.
     */
    public static function matches(Route $route): bool
    {
        return collect($route->middleware())->contains(fn (string $middleware): bool => Str::is(['nova', 'nova:*'], $middleware));
    }

    /**
     * @return array<string, mixed>
     */
    private function features(): array
    {
        $fortify = Nova::fortify();
        $options = $this->config->get('igne-nova-auth.context.features', []);
        $options = \is_array($options) ? $options : [];
        $features = [];

        foreach ([
            Feature::TwoFactor->value => Features::twoFactorAuthentication(),
            Feature::PasswordReset->value => Features::resetPasswords(),
            Feature::PasswordUpdate->value => Features::updatePasswords(),
        ] as $feature => $fortifyFeature) {
            $features[$feature] = $fortify->enabled($fortifyFeature) ? ($options[$feature] ?? true) : false;
        }

        foreach ([Feature::MagicLink->value, Feature::Sessions->value, Feature::NewDeviceNotification->value] as $feature) {
            $features[$feature] = $options[$feature] ?? false;
        }

        return $features;
    }
}

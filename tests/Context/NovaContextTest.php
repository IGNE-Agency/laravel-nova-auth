<?php

declare(strict_types=1);

use Igne\Auth\Contexts\Contexts;
use Igne\Auth\Feature;
use Igne\NovaAuth\Tests\Fixtures\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Fortify\Features;
use Laravel\Nova\Nova;

beforeEach(function (): void {
    config(['authentication.contexts.default.features.two_factor.required' => true]);
    $this->admin = User::factory()->create();
    Gate::define('viewNova', fn (User $user): bool => $user->is($this->admin));
});

it('adds the Nova context, which laravel-auth accepts once the app booted', function (): void {
    $contexts = app(Contexts::class);

    expect($contexts->get('nova')->name)->toBe('nova')
        ->and(fn () => $contexts->validate())->not->toThrow(LogicException::class);
});

it('refuses an app context of its own named nova', function (): void {
    config(['authentication.contexts.nova' => ['prefix' => 'other-nova']]);

    expect(fn () => app(Contexts::class)->validate())
        ->toThrow(LogicException::class, 'The [nova] authentication context is defined by an integration; pick another name.');
});

it('runs on Nova\'s path, guard and password broker', function (): void {
    $context = app(Contexts::class)->get('nova');

    expect($context->prefix)->toBe(Nova::path())
        ->and($context->sessionGuard)->toBe('web')
        ->and($context->apiGuard)->toBe('web');
});

it('offers the features of Nova\'s own Fortify setup', function (): void {
    $context = app(Contexts::class)->get('nova');

    // Nova turns password resets on with its reset routes.
    expect($context->hasFeature(Feature::TwoFactor))->toBeTrue()
        ->and($context->hasFeature(Feature::PasswordUpdate))->toBeTrue()
        ->and($context->hasFeature(Feature::PasswordReset))->toBeTrue()
        ->and($context->hasFeature(Feature::Sessions))->toBeFalse()
        ->and($context->hasFeature(Feature::MagicLink))->toBeFalse()
        ->and($context->configuresFortify)->toBeFalse();
});

it('turns on a feature Nova\'s Fortify setup doesn\'t have, from its own config', function (): void {
    config(['igne-nova-auth.context.features.sessions' => true]);

    expect(app(Contexts::class)->get('nova')->hasFeature(Feature::Sessions))->toBeTrue();
});

it('keeps a feature Nova\'s Fortify setup turns off off, whatever its config says', function (): void {
    Nova::fortify()->features([Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])]);
    config(['igne-nova-auth.context.features.password_update' => true]);

    expect(app(Contexts::class)->get('nova')->hasFeature(Feature::PasswordUpdate))->toBeFalse();
});

it('follows its own two-factor options on Nova\'s pages', function (): void {
    config(['igne-nova-auth.context.features.two_factor.required' => false]);

    $this->actingAs($this->admin)
        ->get(route('nova.pages.index', ['resource' => 'users']))
        ->assertOk();
});

it('leaves Fortify\'s config to Nova on Nova\'s routes', function (): void {
    $appFeatures = config('fortify.features');

    $this->postJson(route('nova.login'), ['email' => $this->admin->email, 'password' => 'password'])->assertOk();

    // Nova itself writes its own list of the same features, in its order.
    expect(config('fortify.features'))->toEqualCanonicalizing($appFeatures);
});

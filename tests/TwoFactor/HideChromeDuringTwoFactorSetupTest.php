<?php

declare(strict_types=1);

use Igne\NovaAuth\Tests\Fixtures\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;

beforeEach(function (): void {
    config(['authentication.contexts.default.features.two_factor.required' => true]);
    Gate::define('viewNova', fn (): bool => true);
    $this->appMenu = static fn (): array => ['the app menu'];
    Nova::mainMenu($this->appMenu);
    Nova::$withGlobalSearch = true;
    Nova::$withNotificationCenter = true;

    // What Nova would render with: the listener runs after the package's.
    $this->served = new ArrayObject;
    $served = $this->served;
    $appMenu = $this->appMenu;
    Event::listen(ServingNova::class, static function () use ($served, $appMenu): void {
        $served[] = [
            'mainMenu' => Nova::$mainMenuCallback === $appMenu,
            'globalSearch' => Nova::$withGlobalSearch,
            'notificationCenter' => Nova::$withNotificationCenter,
            'passwordUpdates' => in_array(Features::updatePasswords(), config('fortify.features', []), true),
        ];
    });
});

afterEach(function (): void {
    // Runs for skipped tests too, and without Nova installed the class is missing.
    if (class_exists(Nova::class)) {
        Nova::$mainMenuCallback = null;
    }
});

it('hides the menu, search, notifications and password panel while two-factor setup is required', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get(route('nova.pages.user-security'))->assertOk();

    expect($this->served[0])->toBe(['mainMenu' => false, 'globalSearch' => false, 'notificationCenter' => false, 'passwordUpdates' => false]);
});

it('sends a password change before the setup to User Security, like any request Nova refuses for the setup', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->putJson($this->novaUrl('/user-security/password'), ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password']);

    $response->assertUnauthorized()->assertExactJson(['redirect' => route('nova.pages.user-security')]);
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('gives the next request of a user with two-factor authentication Nova\'s own settings back', function (): void {
    $this->actingAs(User::factory()->create());
    $this->get(route('nova.pages.user-security'))->assertOk();
    expect($this->served[0]['globalSearch'])->toBeFalse();

    $this->forgetAuthenticatedUsers();
    $admin = User::factory()->withTwoFactorAuthentication()->create();
    $this->trustTwoFactorSession($admin);
    $this->actingAs($admin);
    $this->get(route('nova.pages.user-security'))->assertOk();

    expect($this->served[1])->toBe(['mainMenu' => true, 'globalSearch' => true, 'notificationCenter' => true, 'passwordUpdates' => true])
        ->and(Nova::$mainMenuCallback)->toBe($this->appMenu)
        ->and(Nova::$withGlobalSearch)->toBeTrue()
        ->and(Nova::$withNotificationCenter)->toBeTrue();
});

describe('turned off', function (): void {
    beforeEach(function (): void {
        config(['igne-nova-auth.two_factor.hide_chrome_during_setup' => false]);
    });

    it('keeps the menu, search, notifications and password panel while two-factor setup is required', function (): void {
        $this->actingAs(User::factory()->create());

        $this->get(route('nova.pages.user-security'))->assertOk();

        expect($this->served[0])->toBe(['mainMenu' => true, 'globalSearch' => true, 'notificationCenter' => true, 'passwordUpdates' => true]);
    });

    it('lets the user change their password before the setup', function (): void {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->postJson(route('nova.password.confirm'), ['password' => 'password'])->assertSuccessful();

        $response = $this->putJson($this->novaUrl('/user-security/password'), ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password']);

        $response->assertSuccessful();
        expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
    });
});

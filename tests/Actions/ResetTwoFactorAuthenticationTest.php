<?php

declare(strict_types=1);

use Igne\Auth\TwoFactor\Notifications\TwoFactorAuthenticationResetNotification;
use Igne\NovaAuth\Tests\Fixtures\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['authentication.contexts.default.features.two_factor.required' => true]);
    $this->admin = User::factory()->create();
    Gate::define('viewNova', fn (User $user): bool => $user->is($this->admin));
});

describe('with the app\'s gate', function (): void {
    beforeEach(function (): void {
        $this->admin->forceFill(User::factory()->withTwoFactorAuthentication()->make()->only(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']))->save();
        Gate::define('resetTwoFactorAuthentication', fn (User $user, User $target): bool => ! $user->is($target));
        $this->trustTwoFactorSession($this->admin);
        $this->actingAs($this->admin);
    });

    it('is offered for the users the gate allows', function (): void {
        $user = User::factory()->withTwoFactorAuthentication()->create();

        $forOtherUser = $this->getJson($this->novaApiUrl('/users/actions').'?'.http_build_query(['resources' => [$user->id]]));
        $forSelf = $this->getJson($this->novaApiUrl('/users/actions').'?'.http_build_query(['resources' => [$this->admin->id]]));

        expect($forOtherUser->assertOk()->json('actions.*.uriKey'))->toContain('reset-two-factor-authentication')
            ->and($forSelf->assertOk()->json('actions.*.uriKey'))->not->toContain('reset-two-factor-authentication');
    });

    it('is a destructive action that asks for the admin\'s own password', function (): void {
        $user = User::factory()->withTwoFactorAuthentication()->create();

        $response = $this->getJson($this->novaApiUrl('/users/actions').'?'.http_build_query(['resources' => [$user->id]]));

        $action = collect($response->assertOk()->json('actions'))->firstWhere('uriKey', 'reset-two-factor-authentication');
        expect($action['destructive'])->toBeTrue()
            ->and($action['confirmText'])->toContain('logged out on every device')
            ->and(collect($action['fields'])->pluck('attribute')->all())->toBe(['password']);
    });

    it('is not offered to a user who may not reset two-factor authentication', function (): void {
        Gate::define('resetTwoFactorAuthentication', fn (): bool => false);
        $user = User::factory()->create();

        $response = $this->getJson($this->novaApiUrl('/users/actions').'?'.http_build_query(['resources' => [$user->id]]));

        expect($response->assertOk()->json('actions.*.uriKey'))->not->toContain('reset-two-factor-authentication');
    });

    it('resets the two-factor authentication of the selected user and tells them who did', function (): void {
        Notification::fake();
        $user = User::factory()->withTwoFactorAuthentication()->create();

        $response = $this->postJson($this->novaApiUrl('/users/action').'?action=reset-two-factor-authentication', ['resources' => (string) $user->id, 'password' => 'password']);

        $response->assertOk();
        expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
        Notification::assertSentTo($user, TwoFactorAuthenticationResetNotification::class, fn (TwoFactorAuthenticationResetNotification $notification): bool => $notification->resetBy?->is($this->admin) === true);
    });

    it('resets nothing without the admin\'s correct password', function (array $input): void {
        Notification::fake();
        $user = User::factory()->withTwoFactorAuthentication()->create();

        $response = $this->postJson($this->novaApiUrl('/users/action').'?action=reset-two-factor-authentication', ['resources' => (string) $user->id, ...$input]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['password']);
        expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
        Notification::assertNothingSent();
    })->with([
        'a wrong password' => [['password' => 'wrong-password']],
        'no password' => [[]],
    ]);
});

describe('without the app\'s gate', function (): void {
    beforeEach(function (): void {
        $this->admin->forceFill(User::factory()->withTwoFactorAuthentication()->make()->only(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']))->save();
        $this->trustTwoFactorSession($this->admin);
        $this->actingAs($this->admin);
    });

    it('is not offered, as laravel-auth\'s gate denies everyone', function (): void {
        $user = User::factory()->withTwoFactorAuthentication()->create();

        $response = $this->getJson($this->novaApiUrl('/users/actions').'?'.http_build_query(['resources' => [$user->id]]));

        expect($response->assertOk()->json('actions.*.uriKey'))->not->toContain('reset-two-factor-authentication');
    });

    it('resets nothing when run anyway', function (): void {
        $user = User::factory()->withTwoFactorAuthentication()->create();

        $response = $this->postJson($this->novaApiUrl('/users/action').'?action=reset-two-factor-authentication', ['resources' => (string) $user->id, 'password' => 'password']);

        $response->assertForbidden();
        expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    });
});

<?php

declare(strict_types=1);

use Igne\Auth\EmailTokens\Models\EmailToken;
use Igne\Auth\Suspension\Models\AccountSuspension;
use Igne\NovaAuth\Tests\Fixtures\User;

it('logs a user into Nova with email and password through the package credential check', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('nova.login'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect();
    $this->assertAuthenticatedAs($user, 'web');
});

it('logs a user without a password into Nova with a magic link, which only the package credential check accepts', function (): void {
    config(['igne-nova-auth.context.features.magic_link' => true]);
    $user = User::factory()->withoutPassword()->create();
    EmailToken::factory()->for($user, 'authenticatable')->withCode('123456')->create();

    $response = $this->post(route('nova.login'), ['email' => $user->email, 'password' => '123456']);

    $response->assertRedirect();
    $this->assertAuthenticatedAs($user, 'web');
});

it('rejects a magic link on Nova when the Nova context does not offer magic links', function (): void {
    $user = User::factory()->withoutPassword()->create();
    EmailToken::factory()->for($user, 'authenticatable')->withCode('123456')->create();

    $this->post(route('nova.login'), ['email' => $user->email, 'password' => '123456']);

    $this->assertGuest('web');
});

it('rejects a wrong Nova password', function (): void {
    $user = User::factory()->create();

    $response = $this->post(route('nova.login'), ['email' => $user->email, 'password' => 'wrong']);

    $response->assertSessionHasErrors('email');
    $this->assertGuest('web');
});

it('logs a user out of Nova through the package logout response', function (): void {
    $user = User::factory()->create();
    $this->post(route('nova.login'), ['email' => $user->email, 'password' => 'password']);

    $response = $this->post(route('nova.logout'));

    $response->assertRedirect();
    $this->assertGuest('web');
});

it('refuses a suspended account on Nova\'s login form with an error on the email field', function (): void {
    $user = User::factory()->create();
    AccountSuspension::factory()->for($user, 'authenticatable')->create();

    $response = $this->from(route('nova.pages.login'))->post(route('nova.login'), ['email' => $user->email, 'password' => 'password']);

    $response->assertRedirect(route('nova.pages.login'))->assertSessionHasErrors(['email' => 'This account is suspended.']);
    $this->assertGuest('web');
});

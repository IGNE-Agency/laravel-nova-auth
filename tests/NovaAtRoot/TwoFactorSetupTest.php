<?php

declare(strict_types=1);

use Igne\NovaAuth\Tests\Fixtures\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    config(['authentication.contexts.default.features.two_factor.required' => true]);
    Gate::define('viewNova', fn (): bool => true);
});

it('runs Nova on the root path', function (): void {
    expect(route('nova.pages.user-security', [], false))->toBe('/user-security');
});

it('keeps User Security and its endpoints reachable for a user who must set up two-factor authentication', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get(route('nova.pages.user-security'))->assertOk();
    $this->postJson(route('nova.password.confirm'), ['password' => 'password'])->assertSuccessful();
    $this->postJson($this->novaUrl('/user-security/two-factor-authentication'))->assertOk();
    $this->getJson($this->novaUrl('/user-security/two-factor-qr-code'))->assertOk();
});

it('still sends the user\'s other pages to User Security', function (): void {
    $this->actingAs(User::factory()->create());

    $this->get(route('nova.pages.index', ['resource' => 'users']))->assertRedirect(route('nova.pages.user-security'));
});

it('keeps the challenge reachable while the login waits for it', function (): void {
    $user = User::factory()->withTwoFactorAuthentication()->create();

    $this->postJson(route('nova.login'), ['email' => $user->email, 'password' => 'password'])->assertOk()->assertExactJson(['two_factor' => true]);

    $this->get(route('nova.two-factor.login'))->assertOk();
    $this->postJson($this->novaUrl('/user-security/two-factor-challenge'), ['code' => $this->twoFactorCode($user)])->assertOk();
});

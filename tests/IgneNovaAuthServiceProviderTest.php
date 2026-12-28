<?php

declare(strict_types=1);

use Igne\NovaAuth\Context\ContextServiceProvider;
use Igne\NovaAuth\PackageServiceProvider;
use Igne\NovaAuth\Tests\Fixtures\User;
use Igne\NovaAuth\TwoFactor\TwoFactorServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

it('registers the package\'s providers', function (string $provider): void {
    expect(app()->getProvider($provider))->toBeInstanceOf($provider);
})->with([
    PackageServiceProvider::class,
    ContextServiceProvider::class,
    TwoFactorServiceProvider::class,
]);

it('merges the package config', function (): void {
    expect(config('igne-nova-auth'))->toBe([
        'context' => ['features' => [], 'mail_links' => []],
        'two_factor' => ['hide_chrome_during_setup' => true],
    ]);
});

it('publishes its config and translations under their own tags', function (): void {
    $packagePath = dirname(__DIR__);

    expect(ServiceProvider::pathsToPublish(PackageServiceProvider::class, 'igne-nova-auth-config'))->toBe([
        $packagePath.'/config/igne-nova-auth.php' => config_path('igne-nova-auth.php'),
    ])->and(ServiceProvider::pathsToPublish(PackageServiceProvider::class, 'igne-nova-auth-lang'))->toBe([
        $packagePath.'/lang' => lang_path('vendor/igne-nova-auth'),
    ]);
});

it('serves Nova next to laravel-auth', function (): void {
    $user = User::factory()->create();
    Gate::define('viewNova', fn (User $viewer): bool => $viewer->is($user));

    $this->actingAs($user)
        ->get(route('nova.pages.index', ['resource' => 'users']))
        ->assertOk();
});

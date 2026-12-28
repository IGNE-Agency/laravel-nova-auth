<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

it('leaves the app\'s own password.confirm route alone', function (): void {
    $uris = collect(app(Router::class)->getRoutes()->getRoutes())->map(fn (Route $route): string => $route->uri());

    expect($uris)->not->toContain('user/confirm-password');
    $this->get(route('password.confirm'))->assertOk()->assertSee('The page of the app');
});

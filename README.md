# igne-agency/laravel-nova-auth

Lets [Laravel Nova](https://nova.laravel.com) 5's own login, two-factor and User Security screens work with [igne-agency/laravel-auth](https://github.com/IGNE-Agency/laravel-auth), and adds account actions to Nova. Install it next to laravel-auth in an app that runs Nova; each feature is opt-in or can be turned off per project.

## Why

laravel-auth enforces two-factor authentication on every route of the app, checks every login against its own rules and owns the account lifecycle. Nova brings its own login, challenge and User Security screens, built on Fortify. Without an adapter the two fight: Nova's pages answer with laravel-auth's JSON errors, its User Security page never notices the setup is done, and admins have no screen to reset, suspend or log out a user. This package makes Nova's screens follow laravel-auth's rules, with Nova's own look.

## Features

| Feature | Default | Turn it on or off |
|---|---|---|
| Nova's login and two-factor challenge on laravel-auth's credential check, lockout and suspension check | On | Always on; see [Two-factor authentication](docs/two-factor.md). |
| Nova as a laravel-auth context, with Nova's guard, password broker and features | On | Always on; `context` changes its features and mail links; see [Nova context](docs/context.md). |
| Only User Security while a user still has to set up two-factor authentication | On | `two_factor.hide_chrome_during_setup`; see [Two-factor authentication](docs/two-factor.md#user-security-only-during-the-setup). |
| Account actions: reset two-factor authentication, suspend, lift a suspension, log out everywhere | Off | Add them to the user resource and define laravel-auth's gates; see [Account actions](docs/actions.md). |

## Requirements

- PHP 8.4
- Laravel 13
- Laravel Nova 5.11 or later
- igne-agency/laravel-auth 0.4

## Install

```bash
composer require igne-agency/laravel-nova-auth
```

Publish the config to change the defaults, and the translations to change the package's texts:

```bash
php artisan vendor:publish --tag=igne-nova-auth-config
php artisan vendor:publish --tag=igne-nova-auth-lang
```

Then set up Nova's Fortify features and the challenge limiter as [Two-factor authentication](docs/two-factor.md#setup) shows.

## Documentation

- [Two-factor authentication](docs/two-factor.md)
- [Nova context](docs/context.md)
- [Account actions](docs/actions.md)
- [Development](docs/development.md)

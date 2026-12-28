# Two-factor authentication

Nova's own screens handle laravel-auth's [two-factor authentication](https://github.com/IGNE-Agency/laravel-auth/blob/main/docs/features/two-factor-authentication.md):

- Nova's login, logout, challenge, password reset pages and assets skip the enforcement, and User Security and Nova's notifications skip the setup check;
- a Nova user without two-factor authentication is sent to User Security, and one on an untrusted device to Nova's challenge, instead of getting a JSON 403. A call of Nova's HTTP client gets a 401 with the page to go to in `redirect`;
- Nova's challenge checks one code of an account at a time and locks after wrong codes in a row, as laravel-auth's own challenge does;
- for a user who must have it, confirming or disabling it on User Security reloads the page, so Nova renders again what depends on it;
- a route named `password.confirm` redirects to Nova's password confirmation page, unless the app defines one or caches its routes.

Nova's challenge has no "remember" option, so Nova logins trust a device for the default trust lifetime.

This works with Nova on any path, `/` included.

## Setup

In the app's `NovaServiceProvider`, turn on Fortify's two-factor feature for Nova:

```php
public function fortify(): void
{
    Nova::fortify()
        ->features([
            Features::updatePasswords(),
            Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
        ])
        ->register();
}
```

In `config/fortify.php`, point Nova's challenge at laravel-auth's limiter:

```php
'limiters' => [
    'two-factor' => 'authentication.two-factor',
],
```

## User Security only, during the setup

While a Nova user still has to set up two-factor authentication, Nova shows only User Security: the main menu, global search, notifications and the password panel are hidden, and a password change is refused. Nova's settings are put back after every request, Octane included.

| Setting | Default | Config |
|---|---|---|
| Hide the rest of Nova during the setup | On | `two_factor.hide_chrome_during_setup` |

The setting is read on every request, so a changed config applies at once.

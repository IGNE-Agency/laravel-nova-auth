# Account actions

Nova actions for the user resource, on top of laravel-auth's [account suspension](https://github.com/IGNE-Agency/laravel-auth/blob/main/docs/features/account-suspension.md), [logging out everywhere](https://github.com/IGNE-Agency/laravel-auth/blob/main/docs/features/sessions-and-devices.md#logging-out-everywhere) and [two-factor reset](https://github.com/IGNE-Agency/laravel-auth/blob/main/docs/features/two-factor-authentication.md#resetting-a-users-two-factor-authentication):

| Action | What it does | Gate |
|---|---|---|
| `SuspendAccount` | Suspends the account, with an optional end (in the future) and a reason of at most 2000 characters, for admins only. The user is logged out everywhere. | `suspendAccount` |
| `LiftSuspension` | Lifts the suspension. | `suspendAccount` |
| `LogOutEverywhere` | Ends every session, access token and trusted device of the user, with the revoke reason `admin_logout`. | `logOutEverywhere` |
| `ResetTwoFactorAuthentication` | Removes the user's authenticator, recovery codes and trusted devices, logs them out everywhere and mails them about it. The admin confirms with their own password. | `resetTwoFactorAuthentication` |

The actions are opt-in: add them to the user resource.

```php
use Igne\NovaAuth\Actions\LiftSuspension;
use Igne\NovaAuth\Actions\LogOutEverywhere;
use Igne\NovaAuth\Actions\ResetTwoFactorAuthentication;
use Igne\NovaAuth\Actions\SuspendAccount;

public function actions(NovaRequest $request): array
{
    return [new ResetTwoFactorAuthentication, new SuspendAccount, new LiftSuspension, new LogOutEverywhere];
}
```

## Gates

The gates belong to laravel-auth, which defines them to **deny everyone**; see its [Gates and guards](https://github.com/IGNE-Agency/laravel-auth/blob/main/docs/gates-and-guards.md#gates). Each gets the admin and the target user. Define them in the app, checking a permission, never a role name:

```php
// AppServiceProvider::boot()
Gate::define('resetTwoFactorAuthentication', fn (User $admin, User $target): bool => $admin->can('manage users'));
Gate::define('suspendAccount', fn (User $admin, User $target): bool => $admin->can('manage users') && ! $admin->is($target));
Gate::define('logOutEverywhere', fn (User $admin, User $target): bool => $admin->can('manage users'));
```

An action is only offered when the gate allows the selected user, and it is refused when run anyway. With several users selected, it acts only on the ones the gate allows.

## Texts

The action texts are in English and Dutch. Publish them with `php artisan vendor:publish --tag=igne-nova-auth-lang` to change them in `lang/vendor/igne-nova-auth/{locale}/actions.php`.

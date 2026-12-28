# Nova context

Nova is a laravel-auth [context](https://github.com/IGNE-Agency/laravel-auth/blob/main/docs/contexts.md) of its own, named `nova`, on Nova's path, guard and password broker. It offers the features Nova's own Fortify setup (`Nova::fortify()`) turns on, and the package never changes Fortify's config on Nova's routes: Nova sets it up itself. A feature Nova's Fortify setup leaves off stays off, whatever the config says.

The Nova context starts from the default context's feature options. `context` in `config/igne-nova-auth.php` changes them:

- `features` overrides options for Nova users only, and turns on features Fortify doesn't have, such as `magic_link`, `sessions` or `new_device_notification`;
- `mail_links` sets where the Nova context's mails link to, in the shape of a context's `mail_links` in `config/authentication.php`.

```php
// config/igne-nova-auth.php
'context' => [
    'features' => [
        'two_factor' => ['required' => true],
        'magic_link' => true,
    ],
    'mail_links' => [],
],
```

A Nova user without a password only logs in with a magic link when `context.features.magic_link` is set here.

The app can't define a context named `nova` in `config/authentication.php` itself: laravel-auth refuses it once the app booted.

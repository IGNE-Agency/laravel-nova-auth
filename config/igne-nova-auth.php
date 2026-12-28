<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| IGNE Nova auth
|--------------------------------------------------------------------------
|
| The settings of the igne-agency/laravel-nova-auth package. Publish this
| file with "php artisan vendor:publish --tag=igne-nova-auth-config" to
| change them. The authentication itself is set up in
| config/authentication.php of igne-agency/laravel-auth.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Nova context
    |--------------------------------------------------------------------------
    |
    | Nova is an authentication context of its own, on Nova's path, guard and
    | password broker.
    |
    | features: the context offers the features Nova's own Fortify setup
    | (Nova::fortify()) turns on, with the default context's options. List a
    | feature here to override its options, or to turn on one Fortify
    | doesn't have, such as "magic_link" or "sessions".
    |
    | mail_links: the pages the mails of the Nova context link to, in the
    | shape of a context's "mail_links" in config/authentication.php.
    |
    */

    'context' => [
        'features' => [],
        'mail_links' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | hide_chrome_during_setup: while a user still has to set up two-factor
    | authentication, Nova shows only User Security, without the main menu,
    | global search, notification center and password panel.
    |
    */

    'two_factor' => [
        'hide_chrome_during_setup' => true,
    ],

];

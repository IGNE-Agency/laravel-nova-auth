# Development

The package runs on its own, on Orchestra Testbench with laravel-auth and Nova. Nova is paid, so `composer install` needs Nova credentials in your Composer auth (`composer config -g http-basic.nova.laravel.com <email> <license key>`):

```bash
composer install
composer lint      # Pint
composer analyse   # Larastan, level max on src and tests/Fixtures
composer test      # Pest
```

`tests/TestCase.php` boots laravel-auth, Fortify, Sanctum and Nova in the provider order of a real app, with the fixture Nova setup in `tests/Fixtures/Nova` (Nova's login, challenge and User Security screens and a user resource; the tests define the `viewNova` gate), an in-memory SQLite database and the fixture user in `tests/Fixtures`. It migrates laravel-auth's, Sanctum's and Nova's tables from their packages.

## Working on laravel-auth at the same time

To run the package against a local checkout of laravel-auth, without changing `composer.json`, install from a copy of it with a path repository:

```bash
jq '.repositories += [{"type": "path", "url": "../laravel-auth", "options": {"versions": {"igne-agency/laravel-auth": "0.4.0"}}}]' composer.json > composer.local.json
COMPOSER=composer.local.json composer update
```

Set the version to the one this package requires. Keep `composer.local.json` and `composer.local.lock` out of commits.

## CI

CI (`.github/workflows/ci.yml`) runs Pint, Larastan and Pest on pull requests and pushes to `main`, on the lowest and the newest dependencies the constraints allow. Nova is installed with the `COMPOSER_AUTH` secret, a JSON object like `{"http-basic":{"nova.laravel.com":{"username":"…","password":"…"}}}`. Without the secret the jobs fail, so the checks can never pass without running. Only pull requests from forks, which GitHub never gives secrets, skip the checks, and say so in a notice.

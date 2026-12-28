<?php

declare(strict_types=1);

namespace Igne\NovaAuth\Tests\Fixtures;

use Carbon\CarbonInterface;
use Igne\Auth\MagicLinks\AuthenticatesWithMagicLink;
use Igne\Auth\MagicLinks\Contracts\MagicLinkAuthenticatable;
use Igne\Auth\Passwords\AuthenticatesWithPassword;
use Igne\Auth\Passwords\Contracts\PasswordAuthenticatable;
use Igne\Auth\Suspension\Contracts\CanBeSuspended;
use Igne\Auth\Suspension\InteractsWithSuspensions;
use Igne\Auth\TwoFactor\Contracts\TwoFactorAuthenticatable;
use Igne\Auth\TwoFactor\InteractsWithTwoFactorAuthentication;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A user model of an app that runs laravel-auth, with every contract the
 * Nova screens and account actions work with.
 *
 * @property int $id
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string|null $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonInterface|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property bool $magic_links_enabled
 */
final class User extends Authenticatable implements CanBeSuspended, MagicLinkAuthenticatable, PasswordAuthenticatable, TwoFactorAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use AuthenticatesWithMagicLink, AuthenticatesWithPassword, HasApiTokens, HasFactory, InteractsWithSuspensions, InteractsWithTwoFactorAuthentication, Notifiable;

    protected $table = 'users';

    protected $guarded = [];

    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'];

    protected $casts = [
        'magic_links_enabled' => 'boolean',
        'two_factor_confirmed_at' => 'datetime',
        'email_verified_at' => 'datetime',
    ];

    public function canAuthenticateWithMagicLink(): bool
    {
        return $this->getAttribute('magic_links_enabled') !== false;
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }
}

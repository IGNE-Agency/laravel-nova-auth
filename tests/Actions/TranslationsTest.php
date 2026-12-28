<?php

declare(strict_types=1);

use Igne\NovaAuth\Actions\LiftSuspension;
use Igne\NovaAuth\Actions\LogOutEverywhere;
use Igne\NovaAuth\Actions\ResetTwoFactorAuthentication;
use Igne\NovaAuth\Actions\SuspendAccount;
use Laravel\Nova\Actions\Action;

it('names the actions in English and Dutch', function (Closure $makeAction, string $english, string $dutch): void {
    app()->setLocale('en');
    $inEnglish = $makeAction();
    $englishName = $inEnglish->name();
    app()->setLocale('nl');
    $inDutch = $makeAction();
    $dutchName = $inDutch->name();

    expect($englishName)->toBe($english)
        ->and($dutchName)->toBe($dutch)
        ->and($inEnglish->confirmText)->not->toStartWith('igne-nova-auth::')
        ->and($inDutch->confirmText)->not->toBe($inEnglish->confirmText);
})->with([
    'reset' => [fn (): Action => new ResetTwoFactorAuthentication, 'Reset two-factor authentication', 'Tweestapsverificatie resetten'],
    'suspend' => [fn (): Action => new SuspendAccount, 'Suspend account', 'Account blokkeren'],
    'lift' => [fn (): Action => new LiftSuspension, 'Lift suspension', 'Blokkade opheffen'],
    'log out' => [fn (): Action => new LogOutEverywhere, 'Log out everywhere', 'Overal uitloggen'],
]);

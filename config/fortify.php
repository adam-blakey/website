<?php

use Laravel\Fortify\Features;

return [
    'prefix' => 'dashboard',
    'home' => '/dashboard',

    'limiters' => [
        'two-factor' => 'two-factor',
        'confirm-password' => '6,1,confirm-password',
    ],

    'features' => [
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
    ],
];

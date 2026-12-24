<?php

return [

    // The first owner, created by app:install. Empty on your own computer means the trial login.
    'admin' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // The first one is the default language.
    'locales' => [
        'en' => ['name' => 'English'],
        'tr' => ['name' => 'Türkçe'],
    ],

    // Symbol of each currency a shop can choose. All of them have two decimals.
    'currencies' => [
        'TRY' => '₺',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
    ],

    // Interface texts the owner may reword. Defaults live in lang/{locale}/public.php.
    'texts' => [
        'track.title',
        'track.intro',
        'track.help',
        'track.not_found',
    ],

];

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

    // Device photos. Every upload is re-encoded to JPEG before it is stored.
    'photos' => [
        'max_per_job' => 8,
        'max_kilobytes' => 8192,
        // Width times height of an upload. Decoding takes about five bytes of memory per pixel.
        'max_pixels' => 25_000_000,
        // Longer side of the stored picture.
        'max_side' => 1600,
    ],

    // A job that has been ready this many days is pointed out on the board.
    'ready_stale_days' => 7,

    // Interface texts the owner may reword. Defaults live in lang/{locale}/public.php.
    'texts' => [
        'track.title',
        'track.intro',
        'track.help',
        'track.not_found',
    ],

];

<?php

return [
    'track' => [
        'title' => 'Follow your repair',
        'intro' => 'Enter the tracking code on your receipt to see how far we are.',
        'help' => 'The code is on your receipt and looks like ABCDE-23456.',
        'not_found' => 'We could not find that code. Check it and try again.',
    ],
    'errors' => [
        '403' => [
            'title' => 'No access',
            'text' => 'You are not allowed to open this page.',
        ],
        '404' => [
            'title' => 'Page not found',
            'text' => 'The address may be wrong.',
        ],
        '413' => [
            'title' => 'Too much at once',
            'text' => 'Those files are too large to send together. Go back and choose fewer or smaller photos.',
        ],
        '419' => [
            'title' => 'The page has expired',
            'text' => 'Go back, reload the page and try again.',
        ],
        '429' => [
            'title' => 'Too many tries',
            'text' => 'Please wait a minute and try again.',
        ],
        '500' => [
            'title' => 'Something went wrong',
            'text' => 'Please try again later.',
        ],
        '503' => [
            'title' => 'Back soon',
            'text' => 'We are doing some maintenance.',
        ],
        'back' => 'Go to the start page',
    ],
];

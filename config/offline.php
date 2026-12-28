<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Standalone offline edition
    |--------------------------------------------------------------------------
    |
    | This branch is the independent desktop edition. Network integrations
    | must be optional and must never be required to start or sell locally.
    |
    */
    'enabled' => env('SIMPLEX_OFFLINE', true),

    'single_business' => env('SIMPLEX_SINGLE_BUSINESS', true),
];

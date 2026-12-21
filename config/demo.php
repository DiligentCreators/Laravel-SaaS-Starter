<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Data
    |--------------------------------------------------------------------------
    |
    | When enabled, demo:sync and db:seed create known demo users and tenants.
    | When disabled, the same commands remove previously seeded demo records.
    |
    */

    'enabled' => filter_var(env('DEMO_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'password' => env('DEMO_PASSWORD', 'password'),

];

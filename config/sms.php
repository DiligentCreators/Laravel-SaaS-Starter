<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | The log driver is the foundation skeleton. A product can add a provider
    | later without changing application call sites.
    |
    */

    'default' => env('SMS_DRIVER', 'log'),

    'from' => env('SMS_FROM'),

];

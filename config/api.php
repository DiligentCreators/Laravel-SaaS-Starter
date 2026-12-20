<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API Token Lifetime
    |--------------------------------------------------------------------------
    |
    | Newly issued personal access tokens expire after this many days. Sanctum
    | rejects expired tokens, and the scheduled prune command removes them.
    |
    */

    'token_lifetime_days' => 30,

];

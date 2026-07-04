<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public self-registration kill switch
    |--------------------------------------------------------------------------
    |
    | User accounts (Breeze auth) in this app exist mainly for admins, not
    | players (players are cookie-based — see App\Models\Player). Once the
    | admin accounts you need have been created, set REGISTRATION_ENABLED=false
    | in production so GET/POST /register stop working entirely — see
    | App\Http\Middleware\EnsureRegistrationIsEnabled and docs/DEPLOYMENT.md.
    |
    */

    'enabled' => (bool) env('REGISTRATION_ENABLED', true),

];

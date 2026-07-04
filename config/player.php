<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Legacy player_code cookie fallback
    |--------------------------------------------------------------------------
    |
    | See App\Services\PlayerCookieService for the full rationale. While
    | enabled, a `player_code` cookie that fails to decrypt is still accepted
    | if its raw value is a 10-digit code matching an existing Player (i.e.
    | a cookie issued before this app started encrypting it), and is then
    | transparently upgraded to an encrypted cookie.
    |
    | This is a deliberate, time-boxed migration aid — disable it (set to
    | false) once the cookie's own 30-day lifetime has elapsed since the
    | encrypted-cookie change was deployed, so a bare/guessed player_code can
    | no longer be used to impersonate a player. See docs/DEPLOYMENT.md.
    |
    */

    'legacy_cookie_fallback' => env('PLAYER_LEGACY_COOKIE_FALLBACK', true),

];

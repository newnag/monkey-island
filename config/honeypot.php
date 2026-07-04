<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Honeypot bot-trap field
    |--------------------------------------------------------------------------
    |
    | Name of the hidden decoy input rendered by <x-honeypot /> (see
    | resources/views/components/honeypot.blade.php). Real users never see or
    | fill it (it's visually hidden off-screen, aria-hidden, tabindex="-1",
    | autocomplete="off" — not a plain `display:none`, since some bots skip
    | fields that are trivially detected as hidden that way). If it arrives
    | non-empty, the submission is treated as a bot. See
    | App\Http\Middleware\VerifyHumanSubmission.
    |
    */

    'field_name' => env('HONEYPOT_FIELD_NAME', 'website'),

    /*
    |--------------------------------------------------------------------------
    | Time-trap field
    |--------------------------------------------------------------------------
    |
    | Name of the hidden field carrying an encrypted "form rendered at"
    | timestamp. A submission arriving less than `min_seconds` after the form
    | was rendered — faster than any human can realistically fill a form —
    | is treated as a bot. The value is encrypted (not just Base64/plain)
    | so it can't be trivially forged or replayed with an arbitrary time.
    |
    */

    'timestamp_field_name' => env('HONEYPOT_TIMESTAMP_FIELD_NAME', 'form_rendered_at'),

    'min_seconds' => (int) env('HONEYPOT_MIN_SECONDS', 3),

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Game modes
    |--------------------------------------------------------------------------
    |
    | The 4 valid game modes. Used for validation (StartGameRequest,
    | GameController::play()) as well as a key into question_counts /
    | time_limits below.
    |
    */
    'modes' => ['single', 'mixed', 'fun', 'ranking'],

    /*
    |--------------------------------------------------------------------------
    | Question count per mode
    |--------------------------------------------------------------------------
    |
    | See App\Services\GameSessionService::questionCountForMode(). `default`
    | is used for any mode not explicitly listed (should not normally happen
    | since `modes` above is the source of truth for valid modes).
    |
    */
    'question_counts' => [
        'single' => 10,
        'mixed' => 20,
        'fun' => 15,
        'ranking' => 25,
        'default' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Time limit (seconds) per mode
    |--------------------------------------------------------------------------
    |
    | See App\Services\GameService::timeLimitForMode().
    |
    */
    'time_limits' => [
        'single' => 30,
        'mixed' => 25,
        'fun' => 60,
        'ranking' => 20,
        'default' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Server-side time enforcement
    |--------------------------------------------------------------------------
    |
    | See App\Services\GameService::submitAnswer(). `time_grace_seconds` is
    | network/round-trip latency slack (NOT extra thinking time);
    | `extra_time_seconds` is how much the `extra_time` helper grants.
    |
    | App\Services\GameService::TIME_GRACE_SECONDS / EXTRA_TIME_SECONDS keep
    | the same values as plain class constants (some tests reference them
    | directly as compile-time constants), with these config values acting as
    | the overridable source of truth at runtime.
    |
    */
    'time_grace_seconds' => 3,
    'extra_time_seconds' => 30,
    'min_answer_ms' => (int) env('GAME_MIN_ANSWER_MS', 300),
    'enforce_min_answer_in_tests' => false,
    'idempotency_ttl_seconds' => 60,

    /*
    |--------------------------------------------------------------------------
    | Helpers (lifelines)
    |--------------------------------------------------------------------------
    |
    | The 4 helper types a player gets per game session (game_sessions.helper_*
    | JSON/boolean columns). See UseHelperRequest and App\Services\HelperService.
    |
    */
    'helper_types' => ['fifty_fifty', 'ask_audience', 'extra_time', 'skip'],

    /*
    |--------------------------------------------------------------------------
    | player_code / player_nickname cookie lifetime (minutes)
    |--------------------------------------------------------------------------
    |
    | 30 days. See App\Services\PlayerCookieService.
    |
    */
    'player_cookie_minutes' => 43200,

];

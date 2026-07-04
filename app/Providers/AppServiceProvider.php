<?php

namespace App\Providers;

use App\Models\Subject;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cache active subjects globally (ใช้บ่อยมาก)
        $this->app->singleton('cached.subjects.active', function () {
            return Cache::remember('subjects.active', 3600, function () {
                return Subject::active()->withCount('questions')->get();
            });
        });

        $this->configureRateLimiting();
    }

    /**
     * Named rate limiters for the anonymous, cookie-based game/gacha API
     * (T3.4). Limits exist to blunt scripted abuse (answer-spam, gacha-draw
     * farming, session/account enumeration), not to throttle normal play.
     *
     * Keys combine IP with a per-client identifier (game session_id or the
     * player_code cookie) instead of IP alone: this app is a classroom-style
     * quiz, so many legitimate players routinely share one NAT IP — an
     * IP-only key would 429 innocent players as soon as a class plays
     * together. IP stays part of the key so an attacker can't dodge the
     * limit simply by minting new session ids/cookies from one machine
     * without also rotating IPs.
     */
    private function configureRateLimiting(): void
    {
        // submitAnswer() is called once per question — per session, ~3/min
        // is natural play; 90/min per session is unreachable by a human but
        // stops answer-spam scripts.
        RateLimiter::for('game-submit-answer', function (Request $request) {
            return Limit::perMinute(90)->by($request->ip().'|'.$request->input('session_id', 'none'));
        });

        // At most 4 helpers exist per session; generous margin for retries.
        RateLimiter::for('game-use-helper', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip().'|'.$request->input('session_id', 'none'));
        });

        // Starting a game is comparatively expensive (builds/shuffles the
        // full question set) and not something a real player does more
        // than a handful of times a minute.
        RateLimiter::for('game-start', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|'.self::playerCookieKey($request));
        });

        RateLimiter::for('gacha-draw', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip().'|'.self::playerCookieKey($request));
        });

        RateLimiter::for('player-nickname', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip().'|'.self::playerCookieKey($request));
        });

        // quitGame() is a cheap idempotent status flip; share the same
        // per-session budget shape as the other game endpoints.
        RateLimiter::for('game-quit', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip().'|'.$request->input('session_id', 'none'));
        });

        $this->configureAuthRateLimiting();
    }

    /**
     * Named rate limiters for the Breeze admin/user auth flow (registration
     * and password reset). Login already has its own per-email+IP 5/min
     * limiter baked into App\Http\Requests\Auth\LoginRequest — these cover
     * the endpoints that had none. Limits are deliberately tight since none
     * of these are actions a legitimate user performs often: real signups
     * and reset requests happen at most a handful of times per hour, so a
     * generous-looking hourly cap still stops scripted registration/email-
     * bombing abuse without inconveniencing anyone real.
     */
    private function configureAuthRateLimiting(): void
    {
        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perHour(5)->by($request->ip());
        });

        // Keyed by IP+email (not IP alone) so one abusive requester can't
        // exhaust the limit for every email address behind the same IP, and
        // one attacker can't email-bomb a single victim by rotating IPs
        // without also guessing many different (used) email addresses.
        RateLimiter::for('auth-forgot-password', function (Request $request) {
            return Limit::perHour(3)->by($request->ip().'|'.Str::lower((string) $request->input('email')));
        });

        RateLimiter::for('auth-reset-password', function (Request $request) {
            return Limit::perHour(10)->by($request->ip().'|'.Str::lower((string) $request->input('email')));
        });
    }

    /**
     * Per-client discriminator for pre-session endpoints: the raw
     * player_code cookie value (opaque ciphertext or legacy code — either
     * way stable per browser). Hashed so the limiter cache key stays short.
     */
    private static function playerCookieKey(Request $request): string
    {
        $cookie = $request->cookie('player_code');

        return is_string($cookie) && $cookie !== '' ? sha1($cookie) : 'anon';
    }
}

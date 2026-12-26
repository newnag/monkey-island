<?php

namespace App\Services;

use App\Models\Player;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Resolves and issues the `player_code` identity cookie.
 *
 * `player_code` is the only thing standing between "this HTTP request" and
 * "this specific Player row" (players are cookie-based, no login — see
 * CLAUDE-conventions.md). If the raw code were ever readable/writable in
 * plain text, anyone who learned another player's code (e.g. from the
 * leaderboard, which already displays it as a nickname fallback) could set
 * it as their own cookie and fully impersonate that player.
 *
 * `player_code` is deliberately kept out of Laravel's automatic
 * EncryptCookies handling (see `bootstrap/app.php`'s `encryptCookies(except:
 * ['player_code'])`) so this service has full control over both directions
 * instead of the framework silently nulling out anything it can't decrypt.
 * That control is what makes the legacy-cookie transition below possible.
 *
 * Transition note: earlier deployments of this app (or the current one,
 * before this change reaches production) may have issued this cookie as a
 * *plain, unencrypted* 10-digit code. If we simply started encrypting the
 * cookie outright, every returning player's existing cookie would fail to
 * decrypt and they would silently be treated as a brand-new anonymous
 * player, losing their nickname/history — effectively logging out the
 * entire existing player base at once. To avoid that:
 *
 *   1. `resolve()` first tries to `Crypt::decryptString()` the cookie (the
 *      normal, fully-secure path for every cookie issued from now on).
 *   2. If that fails, and legacy fallback is enabled
 *      (`config('player.legacy_cookie_fallback')`), the raw cookie value is
 *      treated as a *possible* legacy plain-text code: it must still match
 *      the strict `player_code` format and an existing Player row. If it
 *      does, the player is granted access **and immediately re-issued an
 *      encrypted cookie** (self-healing) so this fallback is never needed
 *      again for that client.
 *
 * This fallback is a deliberate, time-boxed trade-off: for as long as it is
 * enabled, anyone who already knows/guesses a raw 10-digit player_code can
 * still authenticate as that player (identical to today's behavior) — it
 * does not, by itself, close that hole. What it does do is guarantee the
 * *new* encrypted cookie can be turned on without an immediate mass
 * logout. Ops should disable `PLAYER_LEGACY_COOKIE_FALLBACK` once the
 * cookie's own lifetime (30 days) has elapsed since deploy, at which point
 * every legitimate returning client has already been self-healed onto an
 * encrypted cookie. See docs/DEPLOYMENT.md.
 */
class PlayerCookieService
{
    public const COOKIE_NAME = 'player_code';

    public const NICKNAME_COOKIE_NAME = 'player_nickname';

    public const COOKIE_MINUTES = 43200; // 30 days

    /**
     * Resolve the Player identified by the current request's `player_code`
     * cookie, if any. Returns null for guests / unrecognized cookies.
     */
    public function resolve(): ?Player
    {
        $raw = Cookie::get(self::COOKIE_NAME);

        if (! $raw) {
            return null;
        }

        try {
            $code = Crypt::decryptString($raw);
        } catch (DecryptException) {
            return $this->resolveLegacyPlaintextCookie($raw);
        }

        return Player::where('player_code', $code)->first();
    }

    /**
     * Encrypt and queue the `player_code` cookie for the given player.
     */
    public function issue(Player $player, ?Request $request = null): void
    {
        $minutes = (int) config('game.player_cookie_minutes', self::COOKIE_MINUTES);
        $secure = $this->shouldBeSecure($request ?? request());

        Cookie::queue(Cookie::make(
            name: self::COOKIE_NAME,
            value: Crypt::encryptString($player->player_code),
            minutes: $minutes,
            path: '/',
            domain: config('session.domain'),
            secure: $secure,
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));
    }

    /**
     * Queue a hardened `player_nickname` cookie with explicit HttpOnly / Secure / SameSite.
     */
    public function issueNickname(string $nickname, ?Request $request = null): void
    {
        $minutes = (int) config('game.player_cookie_minutes', self::COOKIE_MINUTES);
        $secure = $this->shouldBeSecure($request ?? request());

        Cookie::queue(Cookie::make(
            name: self::NICKNAME_COOKIE_NAME,
            value: $nickname,
            minutes: $minutes,
            path: '/',
            domain: config('session.domain'),
            secure: $secure,
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        ));
    }

    /**
     * Forget the `player_code` cookie.
     */
    public function forget(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE_NAME));
    }

    /**
     * Best-effort, time-boxed acceptance of a pre-encryption plain-text
     * `player_code` cookie. See the class docblock for the full rationale.
     */
    private function resolveLegacyPlaintextCookie(string $raw): ?Player
    {
        if (! config('player.legacy_cookie_fallback')) {
            return null;
        }

        // Legacy cookies only ever stored the bare 10-digit code — anything
        // else is either corrupted or a forged/garbage value either way.
        if (! preg_match('/^\d{10}$/', $raw)) {
            return null;
        }

        $player = Player::where('player_code', $raw)->first();

        if ($player) {
            Log::info('player_cookie.legacy_fallback_used', [
                'player_id' => $player->id,
                'ip' => request()?->ip(),
            ]);

            // Self-heal: this client now gets a properly encrypted cookie,
            // so the fallback above is never exercised again for them.
            $this->issue($player);
        }

        return $player;
    }

    private function shouldBeSecure(?Request $request): bool
    {
        $configured = config('session.secure');

        if (is_bool($configured)) {
            return $configured || ($request?->isSecure() ?? false);
        }

        return $request?->isSecure() ?? false;
    }
}

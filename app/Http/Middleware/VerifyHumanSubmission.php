<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight, key-free bot mitigation for public forms (currently: /register
 * — see config/honeypot.php and resources/views/components/honeypot.blade.php).
 * Reusable on any POST route via `->middleware('human')` (or
 * `human:<honeypot field>,<timestamp field>,<min seconds>` to override the
 * config defaults per-route).
 *
 * Two independent checks, either one alone is enough to flag a bot:
 *  - Honeypot: a decoy field a human never fills in (visually hidden, but not
 *    via a trivially-detectable `display:none`); non-empty means a bot's
 *    generic form-filler populated every field.
 *  - Time trap: an encrypted "form rendered at" timestamp. A submission
 *    arriving faster than `min_seconds` after render is almost certainly a
 *    scripted POST, not a human filling in a form. A missing/undecryptable
 *    timestamp (e.g. a bot posting straight to the endpoint without ever
 *    fetching the form) is treated the same as "too fast".
 *
 * On detection we deliberately do NOT return a 4xx or a validation error —
 * that would tell an attacker exactly which check tripped and let them
 * iterate. Instead we silently redirect back as if nothing unusual happened
 * (no user/record is created, no error is shown).
 */
class VerifyHumanSubmission
{
    public function handle(
        Request $request,
        Closure $next,
        ?string $honeypotField = null,
        ?string $timestampField = null,
        ?string $minSeconds = null,
    ): Response {
        $honeypotField ??= (string) config('honeypot.field_name');
        $timestampField ??= (string) config('honeypot.timestamp_field_name');
        $threshold = $minSeconds !== null ? (int) $minSeconds : (int) config('honeypot.min_seconds');

        if ($this->looksLikeBot($request, $honeypotField, $timestampField, $threshold)) {
            return redirect()->back();
        }

        return $next($request);
    }

    private function looksLikeBot(Request $request, string $honeypotField, string $timestampField, int $threshold): bool
    {
        if (filled($request->input($honeypotField))) {
            return true;
        }

        $token = $request->input($timestampField);

        if (! is_string($token) || $token === '') {
            return true;
        }

        try {
            $renderedAt = (int) decrypt($token);
        } catch (DecryptException) {
            return true;
        }

        return (now()->timestamp - $renderedAt) < $threshold;
    }
}

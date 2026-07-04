<?php

namespace App\Http\Middleware;

use App\Services\PlayerCookieService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the current cookie-based Player (if any) exactly once per
 * request and makes it available to controllers via
 * `$request->attributes->get('player')` / `Controller::currentPlayer()`,
 * instead of every controller calling PlayerCookieService::resolve() itself
 * (previously duplicated across GameController, PlayerController,
 * CardController, GachaController).
 *
 * Deliberately does NOT redirect/guard on a missing player itself: what to
 * do when there is no player (redirect to nickname setup, respond 401 JSON,
 * or simply allow a null player through) differs per route and stays the
 * responsibility of each controller action — see T4.3 notes.
 */
class ResolvePlayer
{
    public function __construct(private readonly PlayerCookieService $playerCookies) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('player', $this->playerCookies->resolve());

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Player;

abstract class Controller
{
    /**
     * The Player resolved for the current request by the `resolve-player`
     * middleware (App\Http\Middleware\ResolvePlayer), or null if no player
     * cookie was present/recognized. Only populated on routes running that
     * middleware — see routes/web.php.
     */
    protected function currentPlayer(): ?Player
    {
        return request()->attributes->get('player');
    }
}

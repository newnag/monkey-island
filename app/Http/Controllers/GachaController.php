<?php

namespace App\Http\Controllers;

use App\Http\Requests\DrawMultipleCardsRequest;
use App\Models\Card;
use App\Services\AntiCheatService;
use App\Services\CacheService;
use App\Services\GachaService;
use Illuminate\Http\Request;

class GachaController extends Controller
{
    public function __construct(
        private readonly GachaService $gachaService,
        private readonly AntiCheatService $antiCheat,
    ) {}

    /**
     * Show gacha page
     */
    public function index()
    {
        $player = $this->currentPlayer();

        if (! $player || empty($player->nickname)) {
            return redirect()->route('player.nickname-setup');
        }

        $totalCards = CacheService::getActiveCards()->count();
        $playerCardsCount = $player->playerCards()->count();
        $rarityInfo = Card::$rarityConfig;

        return view('gacha.index', compact('player', 'totalCards', 'playerCardsCount', 'rarityInfo'));
    }

    /**
     * Draw single card with concurrency lock, DB transaction, and idempotency guard.
     */
    public function drawSingle(Request $request)
    {
        $player = $this->currentPlayer();
        if (! $player) {
            return response()->json(['error' => 'Player not found'], 404);
        }

        $result = $this->gachaService->drawSingle($player, $this->antiCheat->extractIdempotencyKey($request));

        return response()->json($result['body'], $result['status']);
    }

    /**
     * Draw multiple cards (5x, 10x) with concurrency lock, DB transaction, and idempotency guard.
     */
    public function drawMultiple(DrawMultipleCardsRequest $request)
    {
        $player = $this->currentPlayer();
        if (! $player) {
            return response()->json(['error' => 'Player not found'], 404);
        }

        $result = $this->gachaService->drawMultiple(
            $player,
            $request->drawCount(),
            $this->antiCheat->extractIdempotencyKey($request),
        );

        return response()->json($result['body'], $result['status']);
    }
}

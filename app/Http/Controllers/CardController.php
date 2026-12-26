<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Services\CacheService;
use Illuminate\Http\Request;

class CardController extends Controller
{
    /**
     * Show all cards (card encyclopedia/catalog) — uses versioned cache, zero N+1.
     */
    public function index(Request $request)
    {
        $cards = CacheService::getAllCards();

        $player = $this->currentPlayer();
        $ownedCardIds = $player
            ? $player->playerCards()->pluck('card_id')->all()
            : [];

        $groupedCounts = $cards->countBy('rarity');
        $rarityStats = [
            'legendary' => (int) ($groupedCounts['legendary'] ?? 0),
            'epic' => (int) ($groupedCounts['epic'] ?? 0),
            'rare' => (int) ($groupedCounts['rare'] ?? 0),
            'common' => (int) ($groupedCounts['common'] ?? 0),
        ];

        return view('cards.index', compact('cards', 'player', 'ownedCardIds', 'rarityStats'));
    }

    /**
     * Show player's card collection — portable SQLite/MySQL ordering & zero N+1.
     */
    public function collection(Request $request)
    {
        $player = $this->currentPlayer();

        if (! $player) {
            return redirect()->route('gacha.index')
                ->with('error', 'กรุณาเข้าสู่ระบบก่อนดูคอลเลกชัน');
        }

        $allCards = CacheService::getAllCards();

        $cards = $player->cards()
            ->orderByRaw("CASE rarity WHEN 'legendary' THEN 1 WHEN 'epic' THEN 2 WHEN 'rare' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        $totalUnique = $allCards->count();
        $ownedUnique = $cards->count();
        $totalQuantity = (int) $cards->sum(fn ($card) => (int) ($card->pivot->quantity ?? 0));

        $stats = [
            'total_unique' => $totalUnique,
            'owned_unique' => $ownedUnique,
            'completion_rate' => $totalUnique > 0 ? round(($ownedUnique / $totalUnique) * 100, 1) : 0,
            'total_quantity' => $totalQuantity,
        ];

        return view('cards.collection', compact('player', 'cards', 'stats', 'allCards'));
    }

    /**
     * Show single card detail
     */
    public function show(Card $card, Request $request)
    {
        $player = $this->currentPlayer();
        $owned = false;
        $quantity = 0;

        if ($player) {
            $playerCard = $player->playerCards()->where('card_id', $card->id)->first();
            if ($playerCard) {
                $owned = true;
                $quantity = $playerCard->quantity;
            }
        }

        return view('cards.show', compact('card', 'player', 'owned', 'quantity'));
    }

    /**
     * API: Get player's collection stats
     */
    public function stats(Request $request)
    {
        $player = $this->currentPlayer();

        if (! $player) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลผู้เล่น',
            ], 401);
        }

        $allCardsCount = CacheService::getAllCards()->count();
        $ownedCards = $player->cards()->select(['cards.id', 'cards.rarity'])->get();
        $ownedUnique = $ownedCards->count();
        $totalQuantity = (int) $ownedCards->sum(fn ($card) => (int) ($card->pivot->quantity ?? 0));

        $stats = [
            'total_unique' => $allCardsCount,
            'owned_unique' => $ownedUnique,
            'completion_rate' => $allCardsCount > 0 ? round(($ownedUnique / $allCardsCount) * 100, 1) : 0,
            'total_quantity' => $totalQuantity,
        ];

        $rarityBreakdown = $ownedCards->countBy('rarity')->toArray();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'rarity_breakdown' => $rarityBreakdown,
        ]);
    }
}

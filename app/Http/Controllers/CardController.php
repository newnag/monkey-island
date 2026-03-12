<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class CardController extends Controller
{
    /**
     * Get current player from player_code cookie
     */
    private function getCurrentPlayer()
    {
        $playerCode = Cookie::get('player_code');
        if (!$playerCode) {
            return null;
        }
        return Player::where('player_code', $playerCode)->first();
    }

    /**
     * Show all cards (card encyclopedia/catalog)
     */
    public function index(Request $request)
    {
        $cards = Card::orderByRaw("FIELD(rarity, 'legendary', 'epic', 'rare', 'common')")
            ->orderBy('name')
            ->get();

        $player = $this->getCurrentPlayer();
        $ownedCardIds = [];
        if ($player) {
            $ownedCardIds = $player->cards()->pluck('cards.id')->toArray();
        }

        $rarityStats = [
            'legendary' => Card::where('rarity', 'legendary')->count(),
            'epic' => Card::where('rarity', 'epic')->count(),
            'rare' => Card::where('rarity', 'rare')->count(),
            'common' => Card::where('rarity', 'common')->count(),
        ];

        return view('cards.index', compact('cards', 'player', 'ownedCardIds', 'rarityStats'));
    }

    /**
     * Show player's card collection
     */
    public function collection(Request $request)
    {
        $player = $this->getCurrentPlayer();
        
        if (!$player) {
            return redirect()->route('gacha.index')
                ->with('error', 'กรุณาเข้าสู่ระบบก่อนดูคอลเลกชัน');
        }

        $cards = $player->cards()
            ->orderByRaw("FIELD(rarity, 'legendary', 'epic', 'rare', 'common')")
            ->orderBy('name')
            ->get();

        $stats = $player->getCardCollectionStats();
        $allCards = Card::all();

        return view('cards.collection', compact('player', 'cards', 'stats', 'allCards'));
    }

    /**
     * Show single card detail
     */
    public function show(Card $card, Request $request)
    {
        $player = $this->getCurrentPlayer();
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
        $player = $this->getCurrentPlayer();
        
        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบข้อมูลผู้เล่น'
            ], 401);
        }

        $stats = $player->getCardCollectionStats();
        $rarityBreakdown = $player->cards()
            ->selectRaw('rarity, count(*) as count')
            ->groupBy('rarity')
            ->pluck('count', 'rarity')
            ->toArray();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'rarity_breakdown' => $rarityBreakdown,
        ]);
    }
}

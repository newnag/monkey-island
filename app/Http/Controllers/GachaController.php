<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Player;
use App\Models\PlayerCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class GachaController extends Controller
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
     * Show the gacha page
     */
    public function index(Request $request)
    {
        $player = $this->getCurrentPlayer();
        $rarityInfo = Card::$rarityConfig;
        
        return view('gacha.index', compact('player', 'rarityInfo'));
    }

    /**
     * Perform a single gacha draw
     */
    public function drawSingle(Request $request)
    {
        $player = $this->getCurrentPlayer();
        
        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'กรุณาเข้าสู่ระบบก่อนสุ่มการ์ด'
            ], 401);
        }

        $card = Card::gachaDraw();
        
        if (!$card) {
            return response()->json([
                'success' => false,
                'message' => 'ยังไม่มีการ์ดในระบบ'
            ], 404);
        }

        // Add to player's collection
        $playerCard = PlayerCard::addToCollection($player->id, $card->id);
        $isNew = $playerCard->quantity === 1;

        return response()->json([
            'success' => true,
            'card' => [
                'id' => $card->id,
                'name' => $card->name,
                'description' => $card->description,
                'image_url' => $card->image_url,
                'rarity' => $card->rarity,
                'rarity_name' => $card->rarity_name,
                'rarity_color' => $card->rarity_color,
                'rarity_bg_color' => $card->rarity_bg_color,
                'rarity_glow' => $card->rarity_glow,
            ],
            'is_new' => $isNew,
            'quantity' => $playerCard->quantity,
        ]);
    }

    /**
     * Perform multiple gacha draws (10 draws)
     */
    public function drawMultiple(Request $request)
    {
        $player = $this->getCurrentPlayer();
        
        if (!$player) {
            return response()->json([
                'success' => false,
                'message' => 'กรุณาเข้าสู่ระบบก่อนสุ่มการ์ด'
            ], 401);
        }

        $count = $request->input('count', 10);
        $count = min(max($count, 1), 10); // Limit to 1-10 draws

        $cards = Card::gachaDrawMultiple($count);
        
        if ($cards->isEmpty() || $cards->first() === null) {
            return response()->json([
                'success' => false,
                'message' => 'ยังไม่มีการ์ดในระบบ'
            ], 404);
        }

        $results = [];
        foreach ($cards as $card) {
            if ($card) {
                $playerCard = PlayerCard::addToCollection($player->id, $card->id);
                $results[] = [
                    'card' => [
                        'id' => $card->id,
                        'name' => $card->name,
                        'description' => $card->description,
                        'image_url' => $card->image_url,
                        'rarity' => $card->rarity,
                        'rarity_name' => $card->rarity_name,
                        'rarity_color' => $card->rarity_color,
                        'rarity_bg_color' => $card->rarity_bg_color,
                        'rarity_glow' => $card->rarity_glow,
                    ],
                    'is_new' => $playerCard->quantity === 1,
                    'quantity' => $playerCard->quantity,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }
}

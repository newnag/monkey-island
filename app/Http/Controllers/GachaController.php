<?php

namespace App\Http\Controllers;

use App\Http\Requests\DrawMultipleCardsRequest;
use App\Models\Card;
use App\Models\Player;
use App\Models\PlayerCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GachaController extends Controller
{
    /**
     * Show gacha page
     */
    public function index()
    {
        $player = $this->currentPlayer();

        if (! $player || empty($player->nickname)) {
            return redirect()->route('player.nickname-setup');
        }

        $totalCards = Card::active()->count();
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

        $idempotencyKey = $this->extractIdempotencyKey($request);
        if ($idempotencyKey !== null && ! $this->claimIdempotencyKey("gacha:single:{$player->id}:{$idempotencyKey}")) {
            return response()->json([
                'success' => false,
                'error' => 'Duplicate gacha draw request',
                'error_code' => 'duplicate_request',
            ], 409);
        }

        $lock = Cache::lock("gacha:player:{$player->id}", 5);
        if (! $lock->get()) {
            return response()->json([
                'success' => false,
                'error' => 'กำลังสุ่มการ์ดอยู่ กรุณารอสักครู่',
                'error_code' => 'concurrent_draw',
            ], 429);
        }

        try {
            $result = DB::transaction(function () use ($player) {
                $lockedPlayer = Player::whereKey($player->id)->lockForUpdate()->first();
                if (! $lockedPlayer) {
                    return null;
                }

                $card = Card::gachaDraw();
                if (! $card) {
                    return false;
                }

                $existingCard = PlayerCard::where('player_id', $lockedPlayer->id)
                    ->where('card_id', $card->id)
                    ->lockForUpdate()
                    ->first();
                $isNew = ! $existingCard;

                $playerCard = PlayerCard::addToCollection($lockedPlayer->id, $card->id);

                return [
                    'card' => $card,
                    'is_new' => $isNew,
                    'quantity' => $playerCard->quantity,
                ];
            });
        } finally {
            $lock->release();
        }

        if ($result === null) {
            return response()->json(['error' => 'Player not found'], 404);
        }

        if ($result === false) {
            return response()->json(['error' => 'No cards available'], 500);
        }

        /** @var Card $card */
        $card = $result['card'];

        return response()->json([
            'success' => true,
            'card' => [
                'id' => $card->id,
                'name' => $card->name,
                'description' => $card->description,
                'rarity' => $card->rarity,
                'rarity_color' => $card->rarity_color,
                'rarity_name' => $card->rarity_name,
                'image_url' => $card->image_url,
                'is_new' => $result['is_new'],
                'quantity' => $result['quantity'],
            ],
        ]);
    }

    /**
     * Draw multiple cards with concurrency lock, DB transaction, and idempotency guard.
     */
    public function drawMultiple(DrawMultipleCardsRequest $request)
    {
        $player = $this->currentPlayer();

        if (! $player) {
            return response()->json(['error' => 'Player not found'], 404);
        }

        $count = (int) $request->validated()['count'];

        $idempotencyKey = $this->extractIdempotencyKey($request);
        if ($idempotencyKey !== null && ! $this->claimIdempotencyKey("gacha:multi:{$player->id}:{$idempotencyKey}")) {
            return response()->json([
                'success' => false,
                'error' => 'Duplicate gacha draw request',
                'error_code' => 'duplicate_request',
            ], 409);
        }

        $lock = Cache::lock("gacha:player:{$player->id}", 5);
        if (! $lock->get()) {
            return response()->json([
                'success' => false,
                'error' => 'กำลังสุ่มการ์ดอยู่ กรุณารอสักครู่',
                'error_code' => 'concurrent_draw',
            ], 429);
        }

        try {
            $drawnCards = DB::transaction(function () use ($player, $count) {
                $lockedPlayer = Player::whereKey($player->id)->lockForUpdate()->first();
                if (! $lockedPlayer) {
                    return null;
                }

                $cards = [];
                for ($i = 0; $i < $count; $i++) {
                    $card = Card::gachaDraw();
                    if (! $card) {
                        continue;
                    }

                    $existingCard = PlayerCard::where('player_id', $lockedPlayer->id)
                        ->where('card_id', $card->id)
                        ->lockForUpdate()
                        ->first();
                    $isNew = ! $existingCard;

                    $playerCard = PlayerCard::addToCollection($lockedPlayer->id, $card->id);

                    $cards[] = [
                        'id' => $card->id,
                        'name' => $card->name,
                        'description' => $card->description,
                        'rarity' => $card->rarity,
                        'rarity_color' => $card->rarity_color,
                        'rarity_name' => $card->rarity_name,
                        'image_url' => $card->image_url,
                        'is_new' => $isNew,
                        'quantity' => $playerCard->quantity,
                    ];
                }

                return $cards;
            });
        } finally {
            $lock->release();
        }

        if ($drawnCards === null) {
            return response()->json(['error' => 'Player not found'], 404);
        }

        return response()->json([
            'success' => true,
            'cards' => $drawnCards,
        ]);
    }

    private function extractIdempotencyKey(Request $request): ?string
    {
        $raw = $request->header('X-Idempotency-Key') ?? $request->input('idempotency_key');
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);

        return $trimmed !== '' ? mb_substr($trimmed, 0, 128) : null;
    }

    private function claimIdempotencyKey(string $cacheKey): bool
    {
        $ttl = (int) config('game.idempotency_ttl_seconds', 60);

        return Cache::add("idempotency:{$cacheKey}", true, $ttl);
    }
}

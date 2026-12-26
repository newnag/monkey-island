<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Player;
use App\Models\PlayerCard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Concurrency-safe gacha draw service with DB row locking, per-player cache
 * lock, and optional idempotency key deduplication.
 */
class GachaService
{
    public function __construct(private readonly AntiCheatService $antiCheat) {}

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    public function drawSingle(Player $player, ?string $idempotencyKey = null): array
    {
        if ($idempotencyKey !== null && ! $this->antiCheat->claimIdempotencyKey("gacha:single:{$player->id}:{$idempotencyKey}")) {
            return [
                'status' => 409,
                'body' => [
                    'success' => false,
                    'error' => 'Duplicate gacha draw request',
                    'error_code' => 'duplicate_request',
                ],
            ];
        }

        $lock = Cache::lock("gacha:player:{$player->id}", 5);
        if (! $lock->get()) {
            return [
                'status' => 429,
                'body' => [
                    'success' => false,
                    'error' => 'กำลังสุ่มการ์ดอยู่ กรุณารอสักครู่',
                    'error_code' => 'concurrent_draw',
                ],
            ];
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
            return ['status' => 404, 'body' => ['error' => 'Player not found']];
        }

        if ($result === false) {
            return ['status' => 500, 'body' => ['error' => 'No cards available']];
        }

        return [
            'status' => 200,
            'body' => [
                'success' => true,
                'card' => $this->formatDrawnCard($result['card'], $result['is_new'], $result['quantity']),
            ],
        ];
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    public function drawMultiple(Player $player, int $count, ?string $idempotencyKey = null): array
    {
        if ($idempotencyKey !== null && ! $this->antiCheat->claimIdempotencyKey("gacha:multi:{$player->id}:{$idempotencyKey}")) {
            return [
                'status' => 409,
                'body' => [
                    'success' => false,
                    'error' => 'Duplicate gacha draw request',
                    'error_code' => 'duplicate_request',
                ],
            ];
        }

        $lock = Cache::lock("gacha:player:{$player->id}", 5);
        if (! $lock->get()) {
            return [
                'status' => 429,
                'body' => [
                    'success' => false,
                    'error' => 'กำลังสุ่มการ์ดอยู่ กรุณารอสักครู่',
                    'error_code' => 'concurrent_draw',
                ],
            ];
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
                    $cards[] = $this->formatDrawnCard($card, $isNew, $playerCard->quantity);
                }

                return $cards;
            });
        } finally {
            $lock->release();
        }

        if ($drawnCards === null) {
            return ['status' => 404, 'body' => ['error' => 'Player not found']];
        }

        return [
            'status' => 200,
            'body' => [
                'success' => true,
                'cards' => $drawnCards,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDrawnCard(Card $card, bool $isNew, int $quantity): array
    {
        return [
            'id' => $card->id,
            'name' => $card->name,
            'description' => $card->description,
            'rarity' => $card->rarity,
            'rarity_color' => $card->rarity_color,
            'rarity_name' => $card->rarity_name,
            'image_url' => $card->image_url,
            'is_new' => $isNew,
            'quantity' => $quantity,
        ];
    }
}

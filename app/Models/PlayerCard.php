<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerCard extends Model
{
    protected $fillable = [
        'player_id',
        'card_id',
        'quantity',
        'first_obtained_at',
    ];

    protected $casts = [
        'first_obtained_at' => 'datetime',
    ];

    /**
     * Get the player
     */
    public function player()
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * Get the card
     */
    public function card()
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * Add card to player's collection with row-level lock when inside a transaction.
     */
    public static function addToCollection($playerId, $cardId, $quantity = 1)
    {
        $playerCard = self::where('player_id', $playerId)
            ->where('card_id', $cardId)
            ->lockForUpdate()
            ->first();

        if ($playerCard) {
            $playerCard->increment('quantity', $quantity);

            return $playerCard->fresh();
        }

        return self::create([
            'player_id' => $playerId,
            'card_id' => $cardId,
            'quantity' => $quantity,
            'first_obtained_at' => now(),
        ]);
    }
}

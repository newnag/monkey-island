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
     * Add card to player's collection
     */
    public static function addToCollection($playerId, $cardId, $quantity = 1)
    {
        $playerCard = self::where('player_id', $playerId)
            ->where('card_id', $cardId)
            ->first();

        if ($playerCard) {
            $playerCard->increment('quantity', $quantity);
            return $playerCard;
        }

        return self::create([
            'player_id' => $playerId,
            'card_id' => $cardId,
            'quantity' => $quantity,
            'first_obtained_at' => now(),
        ]);
    }
}

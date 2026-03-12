<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Player extends Model
{
    protected $fillable = [
        'player_code',
        'nickname',
        'ip_address',
    ];

    public function gameSessions()
    {
        return $this->hasMany(GameSession::class);
    }

    public function leaderboards()
    {
        return $this->hasMany(Leaderboard::class);
    }

    /**
     * Cards owned by this player
     */
    public function cards()
    {
        return $this->belongsToMany(Card::class, 'player_cards')
            ->withPivot('quantity', 'first_obtained_at')
            ->withTimestamps();
    }

    /**
     * Player cards pivot records
     */
    public function playerCards()
    {
        return $this->hasMany(PlayerCard::class);
    }

    /**
     * Get collection statistics
     */
    public function getCardCollectionStats()
    {
        $totalCards = Card::count();
        $ownedCards = $this->cards()->count();
        $totalQuantity = $this->playerCards()->sum('quantity');

        return [
            'total_unique' => $totalCards,
            'owned_unique' => $ownedCards,
            'completion_rate' => $totalCards > 0 ? round(($ownedCards / $totalCards) * 100, 1) : 0,
            'total_quantity' => $totalQuantity,
        ];
    }

    public static function generatePlayerCode()
    {
        do {
            $code = str_pad(random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
        } while (self::where('player_code', $code)->exists());

        return $code;
    }

    public function getBestScore($subjectId = null, $mode = null)
    {
        $query = $this->leaderboards();

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        if ($mode) {
            $query->where('mode', $mode);
        }

        return $query->orderByDesc('score')
            ->orderBy('time_taken')
            ->first();
    }
}

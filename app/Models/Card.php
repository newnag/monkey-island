<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image_path',
        'rarity',
        'rarity_weight',
    ];

    /**
     * Rarity configuration with display names and colors
     */
    public static $rarityConfig = [
        'common' => [
            'name' => 'ธรรมดา',
            'color' => '#9CA3AF',
            'bg_color' => 'from-gray-400 to-gray-600',
            'glow' => 'shadow-gray-400/50',
            'weight' => 60,
        ],
        'rare' => [
            'name' => 'หายาก',
            'color' => '#3B82F6',
            'bg_color' => 'from-blue-400 to-blue-600',
            'glow' => 'shadow-blue-400/50',
            'weight' => 25,
        ],
        'epic' => [
            'name' => 'ยอดเยี่ยม',
            'color' => '#A855F7',
            'bg_color' => 'from-purple-400 to-purple-600',
            'glow' => 'shadow-purple-400/50',
            'weight' => 12,
        ],
        'legendary' => [
            'name' => 'ตำนาน',
            'color' => '#F59E0B',
            'bg_color' => 'from-yellow-400 to-orange-500',
            'glow' => 'shadow-yellow-400/50',
            'weight' => 3,
        ],
    ];

    /**
     * Get rarity display name in Thai
     */
    public function getRarityNameAttribute()
    {
        return self::$rarityConfig[$this->rarity]['name'] ?? $this->rarity;
    }

    /**
     * Get rarity color
     */
    public function getRarityColorAttribute()
    {
        return self::$rarityConfig[$this->rarity]['color'] ?? '#9CA3AF';
    }

    /**
     * Get rarity background gradient
     */
    public function getRarityBgColorAttribute()
    {
        return self::$rarityConfig[$this->rarity]['bg_color'] ?? 'from-gray-400 to-gray-600';
    }

    /**
     * Get rarity glow effect
     */
    public function getRarityGlowAttribute()
    {
        return self::$rarityConfig[$this->rarity]['glow'] ?? 'shadow-gray-400/50';
    }

    /**
     * Players who own this card
     */
    public function players()
    {
        return $this->belongsToMany(Player::class, 'player_cards')
            ->withPivot('quantity', 'first_obtained_at')
            ->withTimestamps();
    }

    /**
     * Get image URL
     */
    public function getImageUrlAttribute()
    {
        return asset('img/' . $this->image_path);
    }

    /**
     * Perform gacha draw - returns a random card based on rarity weights
     */
    public static function gachaDraw()
    {
        $cards = self::all();
        
        if ($cards->isEmpty()) {
            return null;
        }

        $totalWeight = $cards->sum('rarity_weight');
        $random = rand(1, $totalWeight);
        $currentWeight = 0;

        foreach ($cards as $card) {
            $currentWeight += $card->rarity_weight;
            if ($random <= $currentWeight) {
                return $card;
            }
        }

        return $cards->last();
    }

    /**
     * Perform multiple gacha draws
     */
    public static function gachaDrawMultiple($count = 10)
    {
        $results = [];
        for ($i = 0; $i < $count; $i++) {
            $results[] = self::gachaDraw();
        }
        return collect($results);
    }
}

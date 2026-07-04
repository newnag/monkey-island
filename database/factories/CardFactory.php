<?php

namespace Database\Factories;

use App\Models\Card;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Card>
 */
class CardFactory extends Factory
{
    protected $model = Card::class;

    public function definition(): array
    {
        $rarity = fake()->randomElement(['common', 'rare', 'epic', 'legendary']);

        return [
            'name' => fake()->unique()->name(),
            'description' => fake()->sentence(),
            'image_path' => 'cards/'.fake()->uuid().'.jpg',
            'rarity' => $rarity,
            'rarity_weight' => Card::$rarityConfig[$rarity]['weight'],
        ];
    }

    public function rarity(string $rarity): static
    {
        return $this->state(fn (array $attributes) => [
            'rarity' => $rarity,
            'rarity_weight' => Card::$rarityConfig[$rarity]['weight'] ?? 100,
        ]);
    }
}

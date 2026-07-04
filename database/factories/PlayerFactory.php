<?php

namespace Database\Factories;

use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Player>
 */
class PlayerFactory extends Factory
{
    protected $model = Player::class;

    public function definition(): array
    {
        return [
            'player_code' => Player::generatePlayerCode(),
            'nickname' => fake()->unique()->userName(),
            'ip_address' => fake()->ipv4(),
        ];
    }

    /**
     * A player who has not yet completed nickname setup.
     */
    public function withoutNickname(): static
    {
        return $this->state(fn (array $attributes) => [
            'nickname' => null,
        ]);
    }
}

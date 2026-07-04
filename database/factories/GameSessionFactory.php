<?php

namespace Database\Factories;

use App\Models\GameSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GameSession>
 *
 * Note: App\Models\GameSession does not `use HasFactory`; instantiate with
 * `GameSessionFactory::new()` rather than `GameSession::factory()`.
 */
class GameSessionFactory extends Factory
{
    protected $model = GameSession::class;

    public function definition(): array
    {
        return [
            'player_id' => PlayerFactory::new(),
            'subject_id' => SubjectFactory::new(),
            'session_id' => 'game_'.uniqid('', true),
            'mode' => 'single',
            'total_questions' => 10,
            'correct_answers' => 0,
            'time_taken' => 0,
            'helpers_used' => [],
            'answers' => null,
            'started_at' => now(),
            'finished_at' => null,
            'status' => 'active',
            'is_completed' => false,
            'current_question_index' => 0,
            'question_started_at' => now(),
            'question_extra_seconds' => 0,
            'total_score' => 0,
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_completed' => true,
            'status' => 'completed',
            'completed_at' => now(),
            'finished_at' => now(),
        ]);
    }

    public function ranking(): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => 'ranking',
            'subject_id' => null,
            'total_questions' => 25,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Leaderboard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Leaderboard>
 *
 * Note: App\Models\Leaderboard does not `use HasFactory`; instantiate with
 * `LeaderboardFactory::new()` rather than `Leaderboard::factory()`.
 */
class LeaderboardFactory extends Factory
{
    protected $model = Leaderboard::class;

    public function definition(): array
    {
        $totalQuestions = 10;
        $score = fake()->numberBetween(0, $totalQuestions);

        return [
            'player_id' => PlayerFactory::new(),
            'game_session_id' => GameSessionFactory::new(),
            'subject_id' => SubjectFactory::new(),
            'mode' => 'ranking',
            'score' => $score,
            'correct_answers' => $score,
            'total_questions' => $totalQuestions,
            'time_taken' => fake()->numberBetween(10, 300),
            'time_used' => fake()->numberBetween(10, 300),
            'accuracy' => $totalQuestions > 0 ? round(($score / $totalQuestions) * 100, 2) : 0,
            'rank' => null,
        ];
    }
}

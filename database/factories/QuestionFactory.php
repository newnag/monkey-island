<?php

namespace Database\Factories;

use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Question>
 *
 * Note: App\Models\Question does not `use HasFactory`, so the conventional
 * `Question::factory()` static helper is unavailable. Instantiate directly
 * with `QuestionFactory::new()` instead (same for the other factories in
 * this directory that reference related models).
 */
class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        // Each option gets distinct, deterministic-looking text so tests can
        // identify "the option that is currently correct" by content rather
        // than by position, even after Question::getShuffledOptionsAndCorrectAnswer()
        // reorders them.
        return [
            'subject_id' => SubjectFactory::new(),
            'question_text' => fake()->unique()->sentence().'?',
            'option_a' => 'Option A '.fake()->unique()->word(),
            'option_b' => 'Option B '.fake()->unique()->word(),
            'option_c' => 'Option C '.fake()->unique()->word(),
            'option_d' => 'Option D '.fake()->unique()->word(),
            'correct_answer' => fake()->randomElement(['a', 'b', 'c', 'd']),
            'image_path' => null,
            'status' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => false,
        ]);
    }

    public function correctAnswer(string $letter): static
    {
        return $this->state(fn (array $attributes) => [
            'correct_answer' => $letter,
        ]);
    }
}

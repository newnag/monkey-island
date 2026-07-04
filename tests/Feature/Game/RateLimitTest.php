<?php

namespace Tests\Feature\Game;

use Database\Factories\QuestionFactory;
use Database\Factories\SubjectFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PlaysGame;
use Tests\TestCase;

/**
 * T3.4: verifies the named rate limiters registered in
 * AppServiceProvider::configureRateLimiting() actually reject excessive
 * traffic with a 429, using `game-start` (limit: 10/min) since it is the
 * cheapest limiter to exhaust deterministically in a test. The other
 * limiters (submit-answer, use-helper, gacha-draw, nickname setup) share the
 * same `throttle:<name>` mechanism and are intentionally set high enough
 * that the rest of the feature suite — which legitimately starts/plays
 * several games per test run — never trips them; see the doc comment on
 * that method for the reasoning behind each limit.
 */
class RateLimitTest extends TestCase
{
    use PlaysGame;
    use RefreshDatabase;

    public function test_starting_a_game_beyond_the_per_minute_limit_is_throttled(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        QuestionFactory::new()->count(10)->for($subject)->create();

        for ($i = 0; $i < 10; $i++) {
            $response = $this->postJson('/game/start', [
                'subject_id' => $subject->id,
                'mode' => 'single',
            ]);

            $response->assertOk();
        }

        // The 11th request within the same minute must be throttled.
        $response = $this->postJson('/game/start', [
            'subject_id' => $subject->id,
            'mode' => 'single',
        ]);

        $response->assertStatus(429);
    }
}

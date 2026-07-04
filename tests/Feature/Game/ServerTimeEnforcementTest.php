<?php

namespace Tests\Feature\Game;

use App\Models\GameSession;
use App\Services\GameService;
use Database\Factories\QuestionFactory;
use Database\Factories\SubjectFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PlaysGame;
use Tests\TestCase;

/**
 * Server-authoritative time enforcement (GameService::submitAnswer()).
 *
 * The client's `time_up` flag is only ever a hint — a modified client could
 * simply never send `time_up: true` and try to answer with unlimited time.
 * These tests drive the real HTTP endpoints while manipulating the clock
 * (`$this->travel()`) to prove the server independently enforces each
 * question's time limit (+ `extra_time` helper bonus + a small network-
 * latency grace period) via `game_sessions.question_started_at` /
 * `question_extra_seconds`, regardless of what the client claims.
 */
class ServerTimeEnforcementTest extends TestCase
{
    use PlaysGame;
    use RefreshDatabase;

    public function test_answering_within_the_time_limit_is_graded_normally(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);
        $question = $questionsById->get($questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        // Well within single mode's 30s limit — no time manipulation needed.
        $response = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey, timeLeft: 20, timeUp: false);

        $response->assertOk()->assertJson([
            'success' => true,
            'correct' => true,
            'time_expired' => false,
        ]);
    }

    public function test_submitting_a_correct_answer_after_the_server_deadline_is_forced_incorrect_even_when_client_claims_time_up_is_false(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);
        $question = $questionsById->get($questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        // single mode = 30s limit + 3s grace = 33s allowed. Travel well past
        // that, then submit a genuinely correct answer while a tampered
        // client would still claim `time_up: false` and a full `time_left`.
        $this->travel(40)->seconds();

        $response = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey, timeLeft: 25, timeUp: false);

        $response->assertOk()->assertJson([
            'success' => true,
            'correct' => false,
            'points_earned' => 0,
            'score' => 0,
            'time_expired' => true,
        ]);

        $session = GameSession::where('session_id', $sessionId)->first();
        $recordedAnswer = $session->answers[(string) $questionPayload['id']];

        $this->assertTrue($recordedAnswer['time_up'], 'Server must record the answer as time-up regardless of the client flag.');
        $this->assertFalse($recordedAnswer['client_time_up'], 'The client-reported flag should still be preserved for audit purposes.');
        $this->assertTrue($recordedAnswer['server_forced_time_up'], 'This must be flagged as a server-forced override, not a client-reported time-up.');
    }

    public function test_timer_resets_for_the_next_question_after_a_forced_time_up(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $firstPayload = $this->currentQuestionPayload($sessionId);
        $firstQuestion = $questionsById->get($firstPayload['id']);
        $firstCorrectKey = $this->correctOptionKeyFor($firstPayload, $firstQuestion);

        // Force question 1 to be graded as time-up.
        $this->travel(40)->seconds();
        $first = $this->submitAnswer($sessionId, $firstPayload['id'], $firstCorrectKey, timeLeft: 0, timeUp: false);
        $first->assertOk()->assertJson(['correct' => false, 'time_expired' => true]);

        $secondPayload = $first->json('next_question');
        $secondQuestion = $questionsById->get($secondPayload['id']);
        $secondCorrectKey = $this->correctOptionKeyFor($secondPayload, $secondQuestion);

        // Submit question 2 immediately (no further time travel) — if the
        // timer had NOT been reset when question 1 advanced, the elapsed
        // time since session start (>= 40s) would still exceed question 2's
        // allowed window and this would be wrongly forced incorrect too.
        $second = $this->submitAnswer($sessionId, $secondPayload['id'], $secondCorrectKey, timeLeft: 25, timeUp: false);

        $second->assertOk()->assertJson([
            'success' => true,
            'correct' => true,
            'points_earned' => 1,
            'score' => 1,
            'time_expired' => false,
        ]);
    }

    public function test_extra_time_helper_extends_the_server_enforced_deadline(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);
        $question = $questionsById->get($questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        $helperResponse = $this->useHelper($sessionId, 'extra_time', $questionPayload['id']);
        $helperResponse->assertOk()->assertJson([
            'success' => true,
            'data' => ['extra_seconds' => GameService::EXTRA_TIME_SECONDS],
        ]);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'question_extra_seconds' => GameService::EXTRA_TIME_SECONDS,
        ]);

        // Without the helper, single mode's allowed window is 30s + 3s grace
        // = 33s, so this 40s travel would normally force a time-up (see the
        // sibling test above). With +30s from the helper the allowed window
        // becomes 63s, so answering at 40s must still be graded normally.
        $this->travel(40)->seconds();

        $response = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey, timeLeft: 5, timeUp: false);

        $response->assertOk()->assertJson([
            'success' => true,
            'correct' => true,
            'points_earned' => 1,
            'score' => 1,
            'time_expired' => false,
        ]);
    }

    public function test_extra_time_bonus_does_not_carry_over_to_the_next_question(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $firstPayload = $this->currentQuestionPayload($sessionId);
        $firstQuestion = $questionsById->get($firstPayload['id']);
        $firstCorrectKey = $this->correctOptionKeyFor($firstPayload, $firstQuestion);

        $this->useHelper($sessionId, 'extra_time', $firstPayload['id'])->assertOk();

        $first = $this->submitAnswer($sessionId, $firstPayload['id'], $firstCorrectKey, timeLeft: 20, timeUp: false);
        $first->assertOk()->assertJson(['correct' => true]);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'question_extra_seconds' => 0,
        ]);

        $secondPayload = $first->json('next_question');
        $secondQuestion = $questionsById->get($secondPayload['id']);
        $secondCorrectKey = $this->correctOptionKeyFor($secondPayload, $secondQuestion);

        // Question 2 never used extra_time, so travelling 40s past its own
        // fresh start must be forced time-up just like the no-helper case.
        $this->travel(40)->seconds();

        $second = $this->submitAnswer($sessionId, $secondPayload['id'], $secondCorrectKey, timeLeft: 25, timeUp: false);

        $second->assertOk()->assertJson([
            'success' => true,
            'correct' => false,
            'points_earned' => 0,
            'time_expired' => true,
        ]);
    }
}

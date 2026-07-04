<?php

namespace Tests\Feature\Game;

use App\Jobs\UpdateLeaderboardRanks;
use App\Models\GameSession;
use App\Models\Leaderboard;
use Database\Factories\QuestionFactory;
use Database\Factories\SubjectFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Concerns\PlaysGame;
use Tests\TestCase;

/**
 * End-to-end coverage of the server-authoritative game loop:
 * GameController::start()/question()/submitAnswer()/useHelper() and
 * GameService::submitAnswer()/skipQuestion(), driven entirely through real
 * HTTP requests (no reaching into GameService directly), matching the
 * documented JSON contract for T1.1.
 */
class GameFlowTest extends TestCase
{
    use PlaysGame;
    use RefreshDatabase;

    public function test_single_mode_full_flow_scores_correctly_and_completes_session(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');

        $questionPayload = $this->currentQuestionPayload($sessionId);

        $expectedCorrect = 0;

        for ($i = 0; $i < 10; $i++) {
            $question = $questionsById->get($questionPayload['id']);
            $this->assertNotNull($question, 'Question id from payload must belong to this session\'s subject.');

            $correctKey = $this->correctOptionKeyFor($questionPayload, $question);
            $answerCorrectly = $i % 2 === 0; // 5 correct, 5 incorrect — deterministic pattern
            $selected = $answerCorrectly ? $correctKey : $this->wrongOptionKeyFor($questionPayload, $correctKey);

            if ($answerCorrectly) {
                $expectedCorrect++;
            }

            $response = $this->submitAnswer($sessionId, $questionPayload['id'], $selected);

            $response->assertOk()->assertJson([
                'success' => true,
                'correct' => $answerCorrectly,
                'points_earned' => $answerCorrectly ? 1 : 0,
                'score' => $expectedCorrect,
                'question_number' => $i + 1,
                'total_questions' => 10,
            ]);

            $json = $response->json();

            if ($i < 9) {
                $this->assertFalse($json['finished']);
                $this->assertNotNull($json['next_question']);
                $this->assertNull($json['redirect_url']);
                $questionPayload = $json['next_question'];
            } else {
                $this->assertTrue($json['finished']);
                $this->assertNull($json['next_question']);
                $this->assertSame(route('game.results', $sessionId), $json['redirect_url']);
            }
        }

        $this->assertSame(5, $expectedCorrect);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'total_score' => $expectedCorrect,
            'correct_answers' => $expectedCorrect,
            'is_completed' => 1,
            'status' => 'completed',
        ]);
    }

    public function test_question_payload_never_leaks_correct_answer_fields(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        QuestionFactory::new()->count(10)->for($subject)->create();

        $sessionId = $this->startGame($subject->id, 'single');

        $questionPayload = $this->currentQuestionPayload($sessionId);
        $this->assertNoCorrectAnswerLeak($questionPayload);

        $submitResponse = $this->submitAnswer($sessionId, $questionPayload['id'], 'option_a');
        $submitResponse->assertOk();

        // The response of a successful submit reveals the correct_answer for
        // the question just answered — that is expected. What must NOT
        // happen is that the *next_question* payload leaks anything.
        $nextQuestion = $submitResponse->json('next_question');
        $this->assertIsArray($nextQuestion);
        $this->assertNoCorrectAnswerLeak($nextQuestion);
    }

    private function assertNoCorrectAnswerLeak(array $questionPayload): void
    {
        foreach (['shuffled_correct_answer', 'original_correct_answer', 'correct', 'correct_answer'] as $forbiddenKey) {
            $this->assertArrayNotHasKey($forbiddenKey, $questionPayload, "Question payload must not leak `{$forbiddenKey}`.");
        }
    }

    public function test_submit_answer_reveals_correct_answer_matching_the_underlying_question(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);
        $question = $questionsById->get($questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        $response = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey);

        $response->assertOk()->assertJson([
            'success' => true,
            'correct' => true,
            'correct_answer' => $correctKey,
        ]);
    }

    public function test_replaying_the_same_question_is_rejected_and_does_not_change_score(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);
        $question = $questionsById->get($questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        $first = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey);
        $first->assertOk()->assertJson(['success' => true, 'correct' => true, 'score' => 1]);

        // Replay the exact same question_id again. Because current_question_index
        // has already advanced past it, GameService rejects this via the
        // "not the current question" guard rather than the explicit
        // already-answered guard — per the documented JSON contract, that
        // message covers both out-of-order submissions AND replays of a
        // question that has been advanced past. The explicit "คำถามนี้ถูกตอบไปแล้ว"
        // message is reserved for a same-current-question double-submit race
        // (two concurrent requests both reading current_question_index
        // before either writes) — not practical to reproduce deterministically
        // in a single-threaded, single-connection SQLite feature test.
        $replay = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey);
        $replay->assertStatus(422)->assertJson([
            'success' => false,
            'message' => 'คำถามนี้ไม่ใช่คำถามปัจจุบัน อาจถูกตอบไปแล้วหรือข้ามลำดับ',
        ]);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'total_score' => 1,
            'correct_answers' => 1,
        ]);
    }

    public function test_out_of_order_question_submission_is_rejected(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);

        // Pick a question id that is NOT the current one.
        $otherQuestionId = $questions->firstWhere('id', '!=', $questionPayload['id'])->id;

        $response = $this->submitAnswer($sessionId, $otherQuestionId, 'option_a');

        $response->assertStatus(422)->assertJson([
            'success' => false,
            'message' => 'คำถามนี้ไม่ใช่คำถามปัจจุบัน อาจถูกตอบไปแล้วหรือข้ามลำดับ',
        ]);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'total_score' => 0,
            'current_question_index' => 0,
        ]);
    }

    public function test_submitting_after_the_game_is_finished_is_rejected(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);

        for ($i = 0; $i < 10; $i++) {
            $question = $questionsById->get($questionPayload['id']);
            $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

            $response = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey);
            $json = $response->json();

            if ($i < 9) {
                $questionPayload = $json['next_question'];
            }
        }

        $this->assertDatabaseHas('game_sessions', ['session_id' => $sessionId, 'is_completed' => 1]);

        // Try to submit once more against the last-known question id.
        $response = $this->submitAnswer($sessionId, $questionPayload['id'], 'option_a');

        $response->assertStatus(422)->assertJson([
            'success' => false,
            'message' => 'เกมนี้จบไปแล้ว',
        ]);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'total_score' => 10,
        ]);
    }

    public function test_skip_helper_advances_question_records_zero_points_and_locks_the_helper(): void
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();
        $questionsById = $questions->keyBy('id');

        $sessionId = $this->startGame($subject->id, 'single');
        $firstQuestion = $this->currentQuestionPayload($sessionId);

        $skipResponse = $this->useHelper($sessionId, 'skip', $firstQuestion['id']);

        $skipResponse->assertOk()->assertJson([
            'success' => true,
            'message' => 'ข้ามคำถามนี้',
        ]);
        $data = $skipResponse->json('data');
        $this->assertFalse($data['finished']);
        $this->assertNotNull($data['next_question']);
        $this->assertSame(1, $data['question_number']);
        $this->assertSame(0, $data['score']);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'current_question_index' => 1,
            'total_score' => 0,
        ]);

        $session = GameSession::where('session_id', $sessionId)->first();
        $this->assertContains('skip', $session->helpers_used, 'The `skip` helper must be recorded in helpers_used.');
        $skippedAnswer = $session->answers[(string) $firstQuestion['id']];
        $this->assertTrue($skippedAnswer['skipped']);
        $this->assertSame(0, $skippedAnswer['points']);
        $this->assertFalse($skippedAnswer['correct']);

        // The next question (question 2) should now be answerable normally —
        // this is the regression the T1.1 follow-up fix targets: skip must
        // advance current_question_index or the next real submit is wrongly
        // rejected as "out of order".
        $nextQuestion = $data['next_question'];
        $question = $questionsById->get($nextQuestion['id']);
        $correctKey = $this->correctOptionKeyFor($nextQuestion, $question);

        $submitResponse = $this->submitAnswer($sessionId, $nextQuestion['id'], $correctKey);
        $submitResponse->assertOk()->assertJson([
            'success' => true,
            'correct' => true,
            'score' => 1,
            'question_number' => 2,
        ]);

        // Using skip a second time must be rejected — only one skip helper per session.
        $secondSkip = $this->useHelper($sessionId, 'skip', $submitResponse->json('next_question')['id']);
        $secondSkip->assertOk()->assertJson([
            'success' => false,
            'message' => 'ใช้ตัวช่วยนี้แล้ว',
        ]);

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'current_question_index' => 2,
        ]);
        $this->assertContains('skip', GameSession::where('session_id', $sessionId)->first()->helpers_used);
    }

    public function test_ranking_mode_completion_updates_the_leaderboard_from_server_side_score(): void
    {
        $this->playAsNewPlayer();

        $subjectOne = SubjectFactory::new()->create();
        $subjectTwo = SubjectFactory::new()->create();
        $questionsOne = QuestionFactory::new()->count(13)->for($subjectOne)->create();
        $questionsTwo = QuestionFactory::new()->count(12)->for($subjectTwo)->create();
        $questionsById = $questionsOne->concat($questionsTwo)->keyBy('id');

        $sessionId = $this->startRankingGame();

        $session = GameSession::where('session_id', $sessionId)->firstOrFail();
        $this->assertSame('ranking', $session->mode);
        $totalQuestions = $session->total_questions;
        $this->assertSame(25, $totalQuestions);

        $questionPayload = $this->currentQuestionPayload($sessionId);

        $expectedCorrect = 0;

        for ($i = 0; $i < $totalQuestions; $i++) {
            $question = $questionsById->get($questionPayload['id']);
            $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

            // Answer every 3rd question incorrectly, rest correctly.
            $answerCorrectly = $i % 3 !== 0;
            $selected = $answerCorrectly ? $correctKey : $this->wrongOptionKeyFor($questionPayload, $correctKey);

            if ($answerCorrectly) {
                $expectedCorrect++;
            }

            $response = $this->submitAnswer($sessionId, $questionPayload['id'], $selected);
            $json = $response->json();

            if ($i < $totalQuestions - 1) {
                $questionPayload = $json['next_question'];
            }
        }

        $this->assertDatabaseHas('game_sessions', [
            'session_id' => $sessionId,
            'total_score' => $expectedCorrect,
            'correct_answers' => $expectedCorrect,
            'is_completed' => 1,
        ]);

        $leaderboard = Leaderboard::where('player_id', $session->player_id)
            ->where('mode', 'ranking')
            ->first();

        $this->assertNotNull($leaderboard, 'A leaderboard row should have been created for the completed ranking session.');
        $this->assertSame($expectedCorrect, $leaderboard->score);
        $this->assertSame($expectedCorrect, $leaderboard->correct_answers);
    }

    public function test_ranking_mode_completion_dispatches_leaderboard_rank_recalculation_job(): void
    {
        Bus::fake();

        $this->playAsNewPlayer();

        $subjectOne = SubjectFactory::new()->create();
        $subjectTwo = SubjectFactory::new()->create();
        $questionsOne = QuestionFactory::new()->count(13)->for($subjectOne)->create();
        $questionsTwo = QuestionFactory::new()->count(12)->for($subjectTwo)->create();
        $questionsById = $questionsOne->concat($questionsTwo)->keyBy('id');

        $sessionId = $this->startRankingGame();
        $session = GameSession::where('session_id', $sessionId)->firstOrFail();
        $totalQuestions = $session->total_questions;

        $questionPayload = $this->currentQuestionPayload($sessionId);

        for ($i = 0; $i < $totalQuestions; $i++) {
            $question = $questionsById->get($questionPayload['id']);
            $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

            $response = $this->submitAnswer($sessionId, $questionPayload['id'], $correctKey);

            if ($i < $totalQuestions - 1) {
                $questionPayload = $response->json('next_question');
            }
        }

        Bus::assertDispatched(UpdateLeaderboardRanks::class, function (UpdateLeaderboardRanks $job) use ($session) {
            return $job->mode === 'ranking' && $job->subjectId === $session->subject_id;
        });
    }

    public function test_ranking_mode_completion_with_worse_score_does_not_dispatch_rank_job(): void
    {
        $this->playAsNewPlayer();

        $subjectOne = SubjectFactory::new()->create();
        $subjectTwo = SubjectFactory::new()->create();
        $questionsOne = QuestionFactory::new()->count(13)->for($subjectOne)->create();
        $questionsTwo = QuestionFactory::new()->count(12)->for($subjectTwo)->create();
        $questionsById = $questionsOne->concat($questionsTwo)->keyBy('id');

        // รอบแรก: ตอบถูกหมด → leaderboard บันทึกคะแนนเต็ม
        $this->playRankingGameToCompletion($questionsById, answerCorrectly: true);

        // รอบสอง: ตอบผิดหมด → คะแนนแย่กว่าเดิม ต้องไม่บันทึกทับและไม่ dispatch job
        Bus::fake();
        $this->playRankingGameToCompletion($questionsById, answerCorrectly: false);

        Bus::assertNotDispatched(UpdateLeaderboardRanks::class);
    }

    private function playRankingGameToCompletion($questionsById, bool $answerCorrectly): void
    {
        $sessionId = $this->startRankingGame();
        $session = GameSession::where('session_id', $sessionId)->firstOrFail();
        $totalQuestions = $session->total_questions;

        $questionPayload = $this->currentQuestionPayload($sessionId);

        for ($i = 0; $i < $totalQuestions; $i++) {
            $question = $questionsById->get($questionPayload['id']);
            $correctKey = $this->correctOptionKeyFor($questionPayload, $question);
            $selected = $answerCorrectly ? $correctKey : $this->wrongOptionKeyFor($questionPayload, $correctKey);

            $response = $this->submitAnswer($sessionId, $questionPayload['id'], $selected);
            $response->assertOk();

            if ($i < $totalQuestions - 1) {
                $questionPayload = $response->json('next_question');
            }
        }
    }
}

<?php

namespace Tests\Feature\Game;

use App\Models\GameSession;
use Database\Factories\QuestionFactory;
use Database\Factories\SubjectFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PlaysGame;
use Tests\TestCase;

/**
 * Coverage for the 4 game "helpers" (lifelines) via POST /game/use-helper:
 * fifty_fifty, ask_audience, extra_time, skip.
 *
 * `skip` is covered in depth in GameFlowTest (it shares submitAnswer()'s
 * locking/anti-replay machinery); this file focuses on the other 3 plus the
 * shared "each helper can only be used once per session" guard.
 */
class HelpersTest extends TestCase
{
    use PlaysGame;
    use RefreshDatabase;

    private function startSessionWithQuestion(): array
    {
        $this->playAsNewPlayer();

        $subject = SubjectFactory::new()->create();
        $questions = QuestionFactory::new()->count(10)->for($subject)->create();

        $sessionId = $this->startGame($subject->id, 'single');
        $questionPayload = $this->currentQuestionPayload($sessionId);

        return [$sessionId, $questionPayload, $questions];
    }

    public function test_fifty_fifty_hides_exactly_two_incorrect_options(): void
    {
        [$sessionId, $questionPayload, $questions] = $this->startSessionWithQuestion();
        $question = $questions->firstWhere('id', $questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        $response = $this->useHelper($sessionId, 'fifty_fifty', $questionPayload['id']);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'ลดตัวเลือกเหลือ 2 ตัวเลือก',
        ]);

        $hiddenOptions = $response->json('data.hidden_options');
        $this->assertCount(2, $hiddenOptions);
        $this->assertNotContains($correctKey, $hiddenOptions, 'fifty_fifty must never hide the correct option.');

        $this->assertContains(
            'fifty_fifty',
            GameSession::where('session_id', $sessionId)->first()->helpers_used
        );
    }

    public function test_fifty_fifty_cannot_be_used_twice(): void
    {
        [$sessionId, $questionPayload] = $this->startSessionWithQuestion();

        $this->useHelper($sessionId, 'fifty_fifty', $questionPayload['id'])->assertOk();

        $second = $this->useHelper($sessionId, 'fifty_fifty', $questionPayload['id']);
        $second->assertJson([
            'success' => false,
            'message' => 'ใช้ตัวช่วยนี้แล้ว',
        ]);
    }

    public function test_ask_audience_returns_percentages_summing_to_one_hundred_biased_to_correct_answer(): void
    {
        [$sessionId, $questionPayload, $questions] = $this->startSessionWithQuestion();
        $question = $questions->firstWhere('id', $questionPayload['id']);
        $correctKey = $this->correctOptionKeyFor($questionPayload, $question);

        $response = $this->useHelper($sessionId, 'ask_audience', $questionPayload['id']);

        $response->assertOk()->assertJson([
            'success' => true,
            'message' => 'ดูผลการสำรวจจากผู้ชม',
        ]);

        $percentages = $response->json('data.percentages');
        $this->assertSame(100, array_sum($percentages));

        // By (documented, pre-existing) design the correct answer is biased
        // to receive 70-85%.
        $this->assertGreaterThanOrEqual(70, $percentages[$correctKey]);
        $this->assertLessThanOrEqual(85, $percentages[$correctKey]);

        foreach ($percentages as $key => $value) {
            if ($key !== $correctKey) {
                $this->assertLessThan($percentages[$correctKey], $value);
            }
        }

        $this->assertContains(
            'ask_audience',
            GameSession::where('session_id', $sessionId)->first()->helpers_used
        );
    }

    public function test_ask_audience_cannot_be_used_twice(): void
    {
        [$sessionId, $questionPayload] = $this->startSessionWithQuestion();

        $this->useHelper($sessionId, 'ask_audience', $questionPayload['id'])->assertOk();

        $second = $this->useHelper($sessionId, 'ask_audience', $questionPayload['id']);
        $second->assertJson([
            'success' => false,
            'message' => 'ใช้ตัวช่วยนี้แล้ว',
        ]);
    }

    public function test_extra_time_grants_thirty_seconds(): void
    {
        [$sessionId, $questionPayload] = $this->startSessionWithQuestion();

        $response = $this->useHelper($sessionId, 'extra_time', $questionPayload['id']);

        $response->assertOk()->assertJson([
            'success' => true,
            'data' => ['extra_seconds' => 30],
            'message' => 'เพิ่มเวลา 30 วินาที',
        ]);

        $this->assertContains(
            'extra_time',
            GameSession::where('session_id', $sessionId)->first()->helpers_used
        );
    }

    public function test_extra_time_cannot_be_used_twice(): void
    {
        [$sessionId, $questionPayload] = $this->startSessionWithQuestion();

        $this->useHelper($sessionId, 'extra_time', $questionPayload['id'])->assertOk();

        $second = $this->useHelper($sessionId, 'extra_time', $questionPayload['id']);
        $second->assertJson([
            'success' => false,
            'message' => 'ใช้ตัวช่วยนี้แล้ว',
        ]);
    }

    public function test_using_helper_on_unknown_session_fails_gracefully(): void
    {
        $this->playAsNewPlayer();

        $response = $this->useHelper('game_does_not_exist', 'extra_time', 1);

        $response->assertJson([
            'success' => false,
            'message' => 'ไม่พบเซสชันเกม',
        ]);
    }
}

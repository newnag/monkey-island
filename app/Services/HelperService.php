<?php

namespace App\Services;

use App\Models\GameSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Applies the 4 game "helpers" (lifelines) — fifty_fifty, ask_audience,
 * extra_time, skip — for POST /game/use-helper.
 *
 * Every public method here returns `['status' => int, 'body' => array]`
 * ready to be handed straight to `response()->json($body, $status)` by the
 * controller, matching the exact JSON contract GameController::useHelper()
 * used to build inline.
 */
class HelperService
{
    public function __construct(private readonly GameService $gameService) {}

    public function use(string $sessionId, string $helperType, int $questionId): array
    {
        if ($helperType === 'skip') {
            return $this->skip($sessionId, $questionId);
        }

        return $this->applyOnceOnlyHelper($sessionId, $helperType);
    }

    /**
     * "skip" advances the server-authoritative current_question_index via
     * GameService, so it is handled separately from the other helpers: the
     * helper is only recorded as "used" (in `helpers_used`) once the skip
     * has actually taken effect (instead of upfront), so a rejected skip
     * (stale question_id, already-completed session, etc.) doesn't silently
     * burn the player's helper for nothing.
     */
    private function skip(string $sessionId, int $questionId): array
    {
        $session = GameSession::where('session_id', $sessionId)
            ->select(['id', 'helpers_used'])
            ->first();

        if (! $session) {
            return $this->response(200, false, 'ไม่พบเซสชันเกม', errorCode: 'session_not_found');
        }

        $helpersUsed = $session->helpers_used ?? [];

        if (in_array('skip', $helpersUsed, true)) {
            return $this->response(200, false, 'ใช้ตัวช่วยนี้แล้ว', errorCode: 'helper_already_used');
        }

        $result = $this->gameService->skipQuestion($sessionId, $questionId);

        if (! $result['ok']) {
            return $this->response($result['status'], false, $result['message'], errorCode: $result['error_code'] ?? null);
        }

        // Re-read helpers_used under a row lock before writing: the snapshot
        // from the pre-check above is stale by now (skipQuestion() ran its own
        // transaction in between), and writing it back unlocked would clobber
        // any helper flag a concurrent use-helper request committed meanwhile
        // (lost update), letting that helper be used again.
        DB::transaction(function () use ($sessionId): void {
            $locked = GameSession::where('session_id', $sessionId)
                ->select(['id', 'helpers_used'])
                ->lockForUpdate()
                ->first();

            $helpersUsed = $locked->helpers_used ?? [];
            $helpersUsed[] = 'skip';

            GameSession::where('session_id', $sessionId)->update([
                'helpers_used' => json_encode(array_values(array_unique($helpersUsed))),
            ]);
        });

        return $this->response(200, true, 'ข้ามคำถามนี้', data: [
            'correct_answer' => $result['correct_answer'],
            'score' => $result['score'],
            'question_number' => $result['question_number'],
            'total_questions' => $result['total_questions'],
            'finished' => $result['finished'],
            'next_question' => $result['next_question'],
            'redirect_url' => $result['redirect_url'],
        ]);
    }

    /**
     * fifty_fifty / ask_audience / extra_time all share the same "usable
     * exactly once per session" guard. Since T4.6 consolidated the 4
     * `helper_*` booleans into a single `helpers_used` JSON column, the
     * previous single-column atomic conditional update
     * (`where($helperField, false)->update([$helperField => true])`) is no
     * longer expressible as one portable query across MySQL/SQLite — so the
     * row is locked for the duration of a transaction instead (the same
     * `lockForUpdate()` + `DB::transaction()` pattern already used by
     * GameService::submitAnswer()/skipQuestion() for the identical
     * concurrent-double-use concern).
     */
    private function applyOnceOnlyHelper(string $sessionId, string $helperType): array
    {
        $outcome = DB::transaction(function () use ($sessionId, $helperType) {
            $session = GameSession::where('session_id', $sessionId)->lockForUpdate()->first();

            if (! $session) {
                return ['status' => 'not_found'];
            }

            $helpersUsed = $session->helpers_used ?? [];

            if (in_array($helperType, $helpersUsed, true)) {
                return ['status' => 'already_used'];
            }

            $helpersUsed[] = $helperType;

            GameSession::where('id', $session->id)->update([
                'helpers_used' => json_encode(array_values(array_unique($helpersUsed))),
            ]);

            return ['status' => 'ok'];
        });

        if ($outcome['status'] === 'not_found') {
            return $this->response(200, false, 'ไม่พบเซสชันเกม', errorCode: 'session_not_found');
        }

        if ($outcome['status'] === 'already_used') {
            return $this->response(200, false, 'ใช้ตัวช่วยนี้แล้ว', errorCode: 'helper_already_used');
        }

        [$data, $message] = match ($helperType) {
            'fifty_fifty' => $this->fiftyFifty($sessionId),
            'ask_audience' => $this->askAudience($sessionId),
            'extra_time' => $this->extraTime($sessionId),
            default => [[], ''],
        };

        if ($data === null) {
            return $this->response(200, false, 'ไม่พบข้อมูลเกม', errorCode: 'session_data_missing');
        }

        return $this->response(200, true, $message, data: $data);
    }

    /**
     * @return array{0: ?array, 1: ?string}
     */
    private function fiftyFifty(string $sessionId): array
    {
        $sessionData = Session::get("game_session_{$sessionId}");
        if (! $sessionData || ! isset($sessionData['questions'])) {
            return [null, null];
        }

        $session = GameSession::where('session_id', $sessionId)
            ->select(['current_question_index'])
            ->first();

        $currentQuestionIndex = $session->current_question_index;
        $questionData = QuizEngineService::hydrateQuestion($sessionData['questions'][$currentQuestionIndex]);

        // Get shuffled correct answer (a, b, c, d format)
        $correctAnswerLetter = $questionData['shuffled_correct_answer'];
        $correctOption = 'option_'.$correctAnswerLetter;

        // Get all non-empty options
        $allOptions = ['option_a', 'option_b', 'option_c', 'option_d'];
        $availableOptions = array_filter($allOptions, function ($opt) use ($questionData) {
            return ! empty(trim($questionData[$opt]));
        });

        // Get incorrect options (excluding correct answer)
        $incorrectOptions = array_filter($availableOptions, function ($opt) use ($correctOption) {
            return $opt !== $correctOption;
        });

        // Randomly select 2 incorrect options to hide
        $incorrectOptionsArray = array_values($incorrectOptions);
        shuffle($incorrectOptionsArray);
        $hiddenOptions = array_slice($incorrectOptionsArray, 0, 2);

        return [['hidden_options' => $hiddenOptions], 'ลดตัวเลือกเหลือ 2 ตัวเลือก'];
    }

    /**
     * @return array{0: ?array, 1: ?string}
     */
    private function askAudience(string $sessionId): array
    {
        $sessionData = Session::get("game_session_{$sessionId}");
        if (! $sessionData || ! isset($sessionData['questions'])) {
            return [null, null];
        }

        $session = GameSession::where('session_id', $sessionId)
            ->select(['current_question_index'])
            ->first();

        $currentQuestionIndex = $session->current_question_index;
        $currentQuestionData = QuizEngineService::hydrateQuestion($sessionData['questions'][$currentQuestionIndex]);
        $shuffledCorrectAnswerLetter = $currentQuestionData['shuffled_correct_answer'];
        $shuffledCorrectOption = 'option_'.$shuffledCorrectAnswerLetter;

        $availableOptions = ['option_a', 'option_b', 'option_c', 'option_d'];
        $availableOptions = array_filter($availableOptions, function ($opt) use ($currentQuestionData) {
            return ! empty($currentQuestionData[$opt]);
        });

        // Generate realistic percentages (correct answer gets 70-85%)
        $percentages = [];
        $correctPercentage = rand(70, 85);
        $remainingPercentage = 100 - $correctPercentage;

        $incorrectOptions = array_filter($availableOptions, function ($opt) use ($shuffledCorrectOption) {
            return $opt !== $shuffledCorrectOption;
        });
        $incorrectCount = count($incorrectOptions);

        // Initialize all available options with 0%
        foreach ($availableOptions as $option) {
            $percentages[$option] = 0;
        }

        // Set correct answer percentage
        $percentages[$shuffledCorrectOption] = $correctPercentage;

        // Distribute remaining percentage among incorrect options
        if ($incorrectCount > 0) {
            $basePercentage = intval($remainingPercentage / $incorrectCount);
            $remainingAfterBase = $remainingPercentage - ($basePercentage * $incorrectCount);

            foreach ($incorrectOptions as $option) {
                $percentages[$option] = $basePercentage;
            }

            // Add remaining to random incorrect option
            if ($remainingAfterBase > 0) {
                $randomIncorrectOption = array_rand($incorrectOptions);
                $percentages[$incorrectOptions[$randomIncorrectOption]] += $remainingAfterBase;
            }
        }

        return [['percentages' => $percentages], 'ดูผลการสำรวจจากผู้ชม'];
    }

    /**
     * Extend the server-side deadline for the CURRENT question by the same
     * amount granted to the client, so submit-answer's elapsed-time
     * enforcement (GameService::submitAnswer()) doesn't force a time-up on a
     * player who legitimately used this helper. Resets to 0 the next time
     * the question pointer advances (see GameService).
     *
     * @return array{0: array, 1: string}
     */
    private function extraTime(string $sessionId): array
    {
        $extraSeconds = (int) config('game.extra_time_seconds', GameService::EXTRA_TIME_SECONDS);

        GameSession::where('session_id', $sessionId)
            ->increment('question_extra_seconds', $extraSeconds);

        return [
            ['extra_seconds' => $extraSeconds],
            'เพิ่มเวลา '.$extraSeconds.' วินาที',
        ];
    }

    private function response(int $status, bool $success, string $message, ?array $data = null, ?string $errorCode = null): array
    {
        $body = ['success' => $success];

        if ($success) {
            $body['data'] = $data ?? [];
        } else {
            $body['error_code'] = $errorCode;
        }

        $body['message'] = $message;

        return ['status' => $status, 'body' => $body];
    }
}

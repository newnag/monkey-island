<?php

namespace App\Services;

use App\Jobs\UpdateLeaderboardRanks;
use App\Models\GameSession;
use App\Models\Leaderboard;
use App\Models\Question;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

/**
 * Server-authoritative game-loop logic for the quiz engine.
 *
 * Everything that decides whether an answer is correct, how many points it is
 * worth, and what the next question looks like lives here so the client is
 * never trusted with anything beyond what it is currently allowed to see.
 */
class GameService
{
    /**
     * Grace period (seconds) added on top of a question's normal time limit
     * before the server forces a submission to be treated as time-up. Exists
     * purely to absorb network/round-trip latency between the client-side
     * timer hitting 0 and the request actually arriving here — it is NOT
     * extra thinking time (the client's own countdown UI still hits 0 on
     * schedule regardless of this value).
     */
    public const TIME_GRACE_SECONDS = 3;

    /**
     * Seconds granted by the `extra_time` helper. Shared constant so the
     * amount the client is told about (GameController::useHelper()) always
     * matches the amount the server actually adds to the enforced deadline
     * (`game_sessions.question_extra_seconds`).
     */
    public const EXTRA_TIME_SECONDS = 30;

    /**
     * Build the client-safe representation of a question: no correct-answer
     * fields, ever. Used both for the initial GET page and for the
     * `next_question` payload returned by submitAnswer().
     */
    public static function publicQuestion(array $questionData, int $questionNumber, int $totalQuestions, int $timeLimit): array
    {
        return [
            'id' => $questionData['id'],
            'question_text' => $questionData['question_text'],
            'option_a' => $questionData['option_a'],
            'option_b' => $questionData['option_b'],
            'option_c' => $questionData['option_c'],
            'option_d' => $questionData['option_d'],
            'difficulty' => $questionData['difficulty'] ?? null,
            'image_path' => $questionData['image_path'] ?? null,
            'subject_name' => $questionData['subject_name'] ?? null,
            'question_number' => $questionNumber,
            'total_questions' => $totalQuestions,
            'time_limit' => $timeLimit,
        ];
    }

    public static function timeLimitForMode(string $mode): int
    {
        return (int) config("game.time_limits.{$mode}", config('game.time_limits.default', 30));
    }

    /**
     * Validate and apply an answer submission.
     *
     * - The correct answer is only ever compared server-side against the
     *   shuffled options stored in the PHP session (never trusts the client).
     * - Replays of an already-answered question, or submissions for a
     *   question that is not the session's current question, are rejected.
     * - The DB row is locked for the duration of the transaction and the
     *   final write uses an optimistic compare-and-swap on
     *   `current_question_index` as defense in depth against concurrent
     *   duplicate requests racing each other.
     *
     * @return array{
     *     ok: bool,
     *     status: int,
     *     message?: string,
     *     correct?: bool,
     *     points_earned?: int,
     *     correct_answer?: string,
     *     score?: int,
     *     question_number?: int,
     *     total_questions?: int,
     *     finished?: bool,
     *     next_question?: array|null,
     *     redirect_url?: string|null,
     * }
     */
    public function submitAnswer(string $sessionId, int $questionId, ?string $selectedAnswer, int $timeLeft, bool $timeUp, ?string $idempotencyKey = null): array
    {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $ttl = (int) config('game.idempotency_ttl_seconds', 60);
            $cacheKey = 'idempotency:submit:'.$sessionId.':'.mb_substr($idempotencyKey, 0, 128);
            if (! Cache::add($cacheKey, true, $ttl)) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'message' => 'คำขอซ้ำสำหรับคำถามนี้',
                    'error_code' => 'duplicate_request',
                ];
            }
        }

        $sessionData = Session::get("game_session_{$sessionId}");

        if (! $sessionData || ! isset($sessionData['questions'])) {
            return ['ok' => false, 'status' => 404, 'message' => 'ไม่พบข้อมูลเกม', 'error_code' => 'session_data_missing'];
        }

        return DB::transaction(function () use ($sessionId, $questionId, $selectedAnswer, $timeLeft, $timeUp, $sessionData) {
            $session = GameSession::where('session_id', $sessionId)->lockForUpdate()->first();

            if (! $session) {
                return ['ok' => false, 'status' => 404, 'message' => 'ไม่พบเซสชันเกม', 'error_code' => 'session_not_found'];
            }

            if ($session->is_completed) {
                return ['ok' => false, 'status' => 422, 'message' => 'เกมนี้จบไปแล้ว', 'error_code' => 'game_completed'];
            }

            $questions = $sessionData['questions'];
            $currentIndex = $session->current_question_index;

            if (! isset($questions[$currentIndex])) {
                return ['ok' => false, 'status' => 422, 'message' => 'ไม่พบคำถามปัจจุบัน', 'error_code' => 'question_not_found'];
            }

            $questionData = $questions[$currentIndex];

            if ((int) $questionData['id'] !== $questionId) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ไม่ใช่คำถามปัจจุบัน อาจถูกตอบไปแล้วหรือข้ามลำดับ', 'error_code' => 'stale_question'];
            }

            // Explicit replay guard, independent of the index check above:
            // once a question id has an entry here it can never be answered again.
            $answers = $session->answers ?? [];
            if (array_key_exists((string) $questionId, $answers)) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ถูกตอบไปแล้ว', 'error_code' => 'already_answered'];
            }

            // Server-authoritative time enforcement: the client's `time_up` flag
            // is only ever a hint. A modified client could simply never send
            // `time_up: true` and try to answer with unlimited time, so the
            // server independently measures how long this question has been the
            // session's current question (`question_started_at`, stamped every
            // time the pointer advances — see the reset below and in
            // skipQuestion()) against its time limit, plus whatever the
            // `extra_time` helper legitimately added
            // (`question_extra_seconds`), plus a small network-latency grace
            // period. Exceeding that is always treated as time-up server-side,
            // regardless of what the client claims.
            $currentTimeLimit = self::timeLimitForMode($session->mode);
            $timeGraceSeconds = (int) config('game.time_grace_seconds', self::TIME_GRACE_SECONDS);
            $allowedSeconds = $currentTimeLimit + (int) $session->question_extra_seconds + $timeGraceSeconds;
            $serverTimeUp = $timeUp;

            if ($session->question_started_at) {
                $nowMs = (int) round(now()->getPreciseTimestamp(3));
                $startedAtMs = isset($sessionData['question_started_at_ms'])
                    ? (int) $sessionData['question_started_at_ms']
                    : (int) round($session->question_started_at->getPreciseTimestamp(3));
                $elapsedMs = $nowMs - $startedAtMs;
                $minAnswerMs = (int) config('game.min_answer_ms', 300);
                $shouldCheckMinTime = ! app()->runningUnitTests() || (bool) config('game.enforce_min_answer_in_tests', false);

                if ($shouldCheckMinTime && ! $timeUp && $selectedAnswer !== null && $minAnswerMs > 0 && $elapsedMs >= 0 && $elapsedMs < $minAnswerMs) {
                    Log::warning('anti_cheat.answer_too_fast', [
                        'session_id' => $sessionId,
                        'question_id' => $questionId,
                        'elapsed_ms' => $elapsedMs,
                        'min_answer_ms' => $minAnswerMs,
                    ]);

                    return [
                        'ok' => false,
                        'status' => 422,
                        'message' => 'ส่งคำตอบเร็วผิดปกติ กรุณาลองใหม่อีกครั้ง',
                        'error_code' => 'answer_too_fast',
                    ];
                }

                $elapsedSeconds = now()->getTimestamp() - $session->question_started_at->getTimestamp();
                if ($elapsedSeconds > $allowedSeconds) {
                    $serverTimeUp = true;
                }
            }

            $selectedLetter = $selectedAnswer ? str_replace('option_', '', $selectedAnswer) : null;
            $correctLetter = $questionData['shuffled_correct_answer'];
            $isCorrect = ! $serverTimeUp && $selectedLetter !== null && $selectedLetter === $correctLetter;
            $pointsEarned = $isCorrect ? 1 : 0;

            $answers[(string) $questionId] = [
                'question_index' => $currentIndex,
                'selected_answer' => $selectedAnswer,
                'correct_answer' => 'option_'.$correctLetter,
                'correct' => $isCorrect,
                'points' => $pointsEarned,
                'time_left' => $timeLeft,
                'time_up' => $serverTimeUp,
                'client_time_up' => $timeUp,
                'server_forced_time_up' => $serverTimeUp && ! $timeUp,
                'answered_at' => now()->toIso8601String(),
            ];

            $newIndex = $currentIndex + 1;
            $gameCompleted = $newIndex >= $session->total_questions;

            $newScore = $session->total_score + $pointsEarned;
            $newCorrectAnswers = $session->correct_answers + ($isCorrect ? 1 : 0);

            $updateData = [
                'current_question_index' => $newIndex,
                'total_score' => $newScore,
                'correct_answers' => $newCorrectAnswers,
                'answers' => json_encode($answers),
                // Reset the per-question timer state for whatever question is
                // now current (the next one, or irrelevant if the game just
                // completed) so a stale elapsed time never carries over.
                'question_started_at' => now(),
                'question_extra_seconds' => 0,
            ];

            if ($gameCompleted) {
                $updateData['is_completed'] = true;
                $updateData['completed_at'] = now();
                $updateData['status'] = 'completed';
            }

            // Optimistic compare-and-swap: only succeeds if this row's pointer is
            // still exactly where we read it. Defense in depth alongside the row
            // lock above, in case of drivers/queues where locking is weaker
            // (e.g. SQLite).
            $affected = GameSession::where('id', $session->id)
                ->where('current_question_index', $currentIndex)
                ->update($updateData);

            if ($affected === 0) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ถูกตอบไปแล้ว', 'error_code' => 'already_answered'];
            }

            $sessionData['question_started_at_ms'] = (int) round(now()->getPreciseTimestamp(3));
            Session::put("game_session_{$sessionId}", $sessionData);

            $session->current_question_index = $newIndex;
            $session->total_score = $newScore;
            $session->correct_answers = $newCorrectAnswers;

            if ($gameCompleted) {
                $session->is_completed = true;
                $session->status = 'completed';
            }

            if ($gameCompleted && $session->mode === 'ranking') {
                $this->updateLeaderboard($session);
            }

            $result = [
                'ok' => true,
                'status' => 200,
                'correct' => $isCorrect,
                'points_earned' => $pointsEarned,
                'correct_answer' => 'option_'.$correctLetter,
                'score' => $newScore,
                'question_number' => $currentIndex + 1,
                'total_questions' => $session->total_questions,
                'finished' => $gameCompleted,
                // Whether the server itself decided this submission was too
                // late (independent of whatever the client claimed) — lets the
                // frontend distinguish an anti-cheat-enforced time-up from a
                // normal wrong answer if it ever wants to.
                'time_expired' => $serverTimeUp,
            ];

            if ($gameCompleted) {
                $result['next_question'] = null;
                $result['redirect_url'] = route('game.results', $sessionId);
            } else {
                $timeLimit = self::timeLimitForMode($session->mode);
                $result['next_question'] = self::publicQuestion($questions[$newIndex], $newIndex + 1, $session->total_questions, $timeLimit);
                $result['redirect_url'] = null;
            }

            return $result;
        });
    }

    /**
     * Apply the "skip" helper to the session's current question.
     *
     * Mirrors submitAnswer()'s validation, locking, and anti-replay/anti-race
     * guards exactly (same current_question_index check, same lockForUpdate +
     * optimistic compare-and-swap), but always records the question as
     * unanswered/skipped worth zero points instead of grading a selected
     * option. This keeps `current_question_index` and `answers` authoritative
     * on the server so a subsequent submitAnswer() for the next question is
     * never rejected by the out-of-order guard.
     *
     * @return array{
     *     ok: bool,
     *     status: int,
     *     message?: string,
     *     correct?: bool,
     *     points_earned?: int,
     *     correct_answer?: string,
     *     score?: int,
     *     question_number?: int,
     *     total_questions?: int,
     *     finished?: bool,
     *     next_question?: array|null,
     *     redirect_url?: string|null,
     * }
     */
    public function skipQuestion(string $sessionId, int $questionId): array
    {
        $sessionData = Session::get("game_session_{$sessionId}");

        if (! $sessionData || ! isset($sessionData['questions'])) {
            return ['ok' => false, 'status' => 404, 'message' => 'ไม่พบข้อมูลเกม', 'error_code' => 'session_data_missing'];
        }

        return DB::transaction(function () use ($sessionId, $questionId, $sessionData) {
            $session = GameSession::where('session_id', $sessionId)->lockForUpdate()->first();

            if (! $session) {
                return ['ok' => false, 'status' => 404, 'message' => 'ไม่พบเซสชันเกม', 'error_code' => 'session_not_found'];
            }

            if ($session->is_completed) {
                return ['ok' => false, 'status' => 422, 'message' => 'เกมนี้จบไปแล้ว', 'error_code' => 'game_completed'];
            }

            $questions = $sessionData['questions'];
            $currentIndex = $session->current_question_index;

            if (! isset($questions[$currentIndex])) {
                return ['ok' => false, 'status' => 422, 'message' => 'ไม่พบคำถามปัจจุบัน', 'error_code' => 'question_not_found'];
            }

            $questionData = $questions[$currentIndex];

            if ((int) $questionData['id'] !== $questionId) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ไม่ใช่คำถามปัจจุบัน อาจถูกตอบไปแล้วหรือข้ามลำดับ', 'error_code' => 'stale_question'];
            }

            $answers = $session->answers ?? [];
            if (array_key_exists((string) $questionId, $answers)) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ถูกตอบไปแล้ว', 'error_code' => 'already_answered'];
            }

            $correctLetter = $questionData['shuffled_correct_answer'];

            // No points gained or lost for a skip — recorded explicitly with
            // `skipped: true` so it is distinguishable in the answers audit
            // trail from a genuine wrong answer or a time-up.
            $answers[(string) $questionId] = [
                'question_index' => $currentIndex,
                'selected_answer' => null,
                'correct_answer' => 'option_'.$correctLetter,
                'correct' => false,
                'points' => 0,
                'skipped' => true,
                'time_left' => null,
                'time_up' => false,
                'answered_at' => now()->toIso8601String(),
            ];

            $newIndex = $currentIndex + 1;
            $gameCompleted = $newIndex >= $session->total_questions;

            $updateData = [
                'current_question_index' => $newIndex,
                'answers' => json_encode($answers),
                // Same timer reset as submitAnswer() — a skip still advances the
                // question pointer, so whatever question is now current starts
                // its enforced deadline fresh.
                'question_started_at' => now(),
                'question_extra_seconds' => 0,
            ];

            if ($gameCompleted) {
                $updateData['is_completed'] = true;
                $updateData['completed_at'] = now();
                $updateData['status'] = 'completed';
            }

            // Same optimistic compare-and-swap as submitAnswer(): only
            // succeeds if the pointer hasn't moved since we read it.
            $affected = GameSession::where('id', $session->id)
                ->where('current_question_index', $currentIndex)
                ->update($updateData);

            if ($affected === 0) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ถูกตอบไปแล้ว', 'error_code' => 'already_answered'];
            }

            $session->current_question_index = $newIndex;

            if ($gameCompleted) {
                $session->is_completed = true;
                $session->status = 'completed';
            }

            if ($gameCompleted && $session->mode === 'ranking') {
                $this->updateLeaderboard($session);
            }

            $result = [
                'ok' => true,
                'status' => 200,
                'correct' => false,
                'points_earned' => 0,
                'correct_answer' => 'option_'.$correctLetter,
                'score' => $session->total_score,
                'question_number' => $currentIndex + 1,
                'total_questions' => $session->total_questions,
                'finished' => $gameCompleted,
            ];

            if ($gameCompleted) {
                $result['next_question'] = null;
                $result['redirect_url'] = route('game.results', $sessionId);
            } else {
                $timeLimit = self::timeLimitForMode($session->mode);
                $result['next_question'] = self::publicQuestion($questions[$newIndex], $newIndex + 1, $session->total_questions, $timeLimit);
                $result['redirect_url'] = null;
            }

            return $result;
        });
    }

    /**
     * Build the view data for GET /game/results/{sessionId}: accuracy,
     * helper usage, timing, ranking-mode leaderboard position, and a
     * per-question review summary.
     *
     * @return array{
     *     correctAnswers: int,
     *     totalQuestions: int,
     *     accuracy: float,
     *     helpersUsedCount: int,
     *     averageTimePerQuestion: float,
     *     leaderboardPosition: ?int,
     *     totalPlayers: ?int,
     *     questionAnswers: array,
     * }
     */
    public function buildResultsSummary(GameSession $session): array
    {
        $correctAnswers = $session->correct_answers;
        $totalQuestions = $session->total_questions;
        $accuracy = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 1) : 0;

        $helpersUsedCount = collect($session->helpers_used ?? [])->unique()->count();

        // Calculate time used
        $timeUsed = $session->completed_at ?
            $session->completed_at->diffInSeconds($session->started_at) : 0;

        $averageTimePerQuestion = $totalQuestions > 0 ?
            round($timeUsed / $totalQuestions, 1) : 0;

        // Get leaderboard position if ranking mode
        $leaderboardPosition = null;
        $totalPlayers = null;
        if ($session->mode === 'ranking') {
            $leaderboard = Leaderboard::where('subject_id', $session->subject_id)
                ->where('mode', 'ranking')
                ->orderBy('score', 'desc')
                ->orderBy('time_used', 'asc')
                ->get();

            $position = $leaderboard->search(function ($item) use ($session) {
                return $item->player_id === $session->player_id;
            });

            if ($position !== false) {
                $leaderboardPosition = $position + 1;
                $totalPlayers = $leaderboard->count();
            }
        }

        $questionAnswers = $this->buildQuestionAnswers($session);

        return compact(
            'correctAnswers',
            'totalQuestions',
            'accuracy',
            'helpersUsedCount',
            'averageTimePerQuestion',
            'leaderboardPosition',
            'totalPlayers',
            'questionAnswers'
        );
    }

    /**
     * Build the per-question review list for the results page from the
     * session's real `answers` audit trail (`GameSession::$answers`, written
     * by submitAnswer()/skipQuestion() above) — no mock/random data.
     *
     * Keeps the exact key structure `resources/views/game/results.blade.php`
     * already reads: question, selected_answer, selected_option,
     * correct_option, correct, points, time_used.
     *
     * @return array<int, array{
     *     question: string,
     *     selected_answer: ?string,
     *     selected_option: ?string,
     *     correct_option: ?string,
     *     correct: bool,
     *     points: int,
     *     time_used: int,
     * }>
     */
    private function buildQuestionAnswers(GameSession $session): array
    {
        $answers = collect($session->answers ?? []);

        if ($answers->isEmpty()) {
            return [];
        }

        // Answers are keyed by question_id (string) in insertion order, which
        // is not guaranteed to match question presentation order — sort by
        // the recorded question_index (0-based position in the session)
        // instead so the review list matches the order the player saw them.
        $orderedAnswers = $answers->sortBy(fn (array $answer) => $answer['question_index'] ?? 0);

        $questionIds = $orderedAnswers->keys()->map(fn ($id) => (int) $id);

        $questions = Question::whereIn('id', $questionIds)
            ->select(['id', 'question_text'])
            ->get()
            ->keyBy('id');

        $timeLimit = self::timeLimitForMode($session->mode);

        return $orderedAnswers
            ->map(function (array $answer, string $questionId) use ($questions, $timeLimit) {
                $question = $questions->get((int) $questionId);
                $selectedAnswer = $answer['selected_answer'] ?? null;
                $correctAnswer = $answer['correct_answer'] ?? null;
                $timeLeft = $answer['time_left'] ?? null;

                return [
                    'question' => $question->question_text ?? ('คำถามที่ '.(($answer['question_index'] ?? 0) + 1)),
                    'selected_answer' => $selectedAnswer,
                    'selected_option' => $selectedAnswer ? strtoupper(str_replace('option_', '', $selectedAnswer)) : null,
                    'correct_option' => $correctAnswer ? strtoupper(str_replace('option_', '', $correctAnswer)) : null,
                    'correct' => (bool) ($answer['correct'] ?? false),
                    'points' => (int) ($answer['points'] ?? 0),
                    'time_used' => $timeLeft !== null ? max($timeLimit - (int) $timeLeft, 0) : 0,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Persist a completed ranking-mode session's score to the leaderboard.
     * Score/correct_answers always come from the GameSession row (server
     * computed in submitAnswer()), never from client input.
     */
    private function updateLeaderboard(GameSession $session): void
    {
        Log::debug('updateLeaderboard called', [
            'session_id' => $session->id,
            'player_id' => $session->player_id,
            'mode' => $session->mode,
            'total_score' => $session->total_score,
        ]);

        $existingRecord = Leaderboard::where('player_id', $session->player_id)
            ->where('mode', $session->mode)
            ->where('subject_id', $session->subject_id)
            ->first();

        if (! $existingRecord || $session->total_score > $existingRecord->score) {
            $timeTaken = $session->started_at ? now()->diffInSeconds($session->started_at) : 0;

            Leaderboard::updateOrCreate(
                [
                    'player_id' => $session->player_id,
                    'subject_id' => $session->subject_id,
                    'mode' => $session->mode,
                ],
                [
                    'game_session_id' => $session->id,
                    'score' => $session->total_score,
                    'correct_answers' => $session->correct_answers,
                    'total_questions' => $session->total_questions,
                    'time_taken' => $timeTaken,
                    'time_used' => $timeTaken,
                    'accuracy' => $session->total_questions > 0
                        ? round(($session->correct_answers / $session->total_questions) * 100, 2)
                        : 0,
                ]
            );

            CacheService::clearLeaderboardCache($session->mode, $session->subject_id);

            // Rank recalculation is a comparatively heavy, whole-scope query
            // (see Leaderboard::updateRanks()) that is not needed to answer
            // this request — queue it so it never blocks the player-facing
            // submit-answer/skip response. afterCommit: we're inside the
            // submitAnswer/skipQuestion transaction; a non-database queue
            // driver would otherwise let the worker run before commit.
            UpdateLeaderboardRanks::dispatch($session->subject_id, $session->mode)->afterCommit();
        }
    }
}

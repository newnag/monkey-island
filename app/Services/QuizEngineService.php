<?php

namespace App\Services;

use App\Models\GameSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Core quiz engine: hydrates thin session question entries via CacheService,
 * evaluates answers & skips under DB row lock + optimistic CAS, and builds
 * results summaries.
 */
class QuizEngineService
{
    public const TIME_GRACE_SECONDS = 3;

    public const EXTRA_TIME_SECONDS = 30;

    public function __construct(
        private readonly AntiCheatService $antiCheat,
        private readonly LeaderboardService $leaderboard,
    ) {}

    public static function timeLimitForMode(string $mode): int
    {
        return (int) config("game.time_limits.{$mode}", config('game.time_limits.default', 30));
    }

    /**
     * Hydrate a thin session question entry (`id`, `option_map`, `shuffled_correct_answer`)
     * into the full shuffled question array using CacheService::getQuestionsByIds().
     *
     * Remains backward-compatible if a caller/test already provides full inline fields.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    public static function hydrateQuestion(array $entry): array
    {
        if (isset($entry['question_text']) && array_key_exists('option_a', $entry)) {
            return $entry;
        }

        $id = (int) ($entry['id'] ?? 0);
        $cached = CacheService::getQuestionsByIds([$id])[$id] ?? null;

        if (! $cached) {
            return array_merge([
                'id' => $id,
                'question_text' => '',
                'option_a' => '',
                'option_b' => '',
                'option_c' => '',
                'option_d' => '',
                'difficulty' => null,
                'image_path' => null,
                'subject_name' => null,
            ], $entry);
        }

        $optionMap = $entry['option_map'] ?? ['a' => 'a', 'b' => 'b', 'c' => 'c', 'd' => 'd'];

        $hydrated = [
            'id' => $cached['id'],
            'question_text' => $cached['question_text'],
            'option_a' => isset($optionMap['a']) && $optionMap['a'] !== null ? ($cached['option_'.$optionMap['a']] ?? '') : '',
            'option_b' => isset($optionMap['b']) && $optionMap['b'] !== null ? ($cached['option_'.$optionMap['b']] ?? '') : '',
            'option_c' => isset($optionMap['c']) && $optionMap['c'] !== null ? ($cached['option_'.$optionMap['c']] ?? '') : '',
            'option_d' => isset($optionMap['d']) && $optionMap['d'] !== null ? ($cached['option_'.$optionMap['d']] ?? '') : '',
            'original_correct_answer' => $cached['correct_answer'],
            'shuffled_correct_answer' => $entry['shuffled_correct_answer'] ?? $cached['correct_answer'],
            'difficulty' => $cached['difficulty'] ?? null,
            'image_path' => $cached['image_path'] ?? null,
        ];

        if (! empty($entry['include_subject_name'])) {
            $hydrated['subject_name'] = $cached['subject_name'] ?? null;
        }

        return $hydrated;
    }

    /**
     * Build the client-safe representation of a question: never includes answer keys.
     *
     * @param  array<string, mixed>  $questionData
     * @return array<string, mixed>
     */
    public static function publicQuestion(array $questionData, int $questionNumber, int $totalQuestions, int $timeLimit): array
    {
        $hydrated = self::hydrateQuestion($questionData);

        return [
            'id' => $hydrated['id'],
            'question_text' => $hydrated['question_text'],
            'option_a' => $hydrated['option_a'],
            'option_b' => $hydrated['option_b'],
            'option_c' => $hydrated['option_c'],
            'option_d' => $hydrated['option_d'],
            'difficulty' => $hydrated['difficulty'] ?? null,
            'image_path' => $hydrated['image_path'] ?? null,
            'subject_name' => $hydrated['subject_name'] ?? null,
            'question_number' => $questionNumber,
            'total_questions' => $totalQuestions,
            'time_limit' => $timeLimit,
        ];
    }

    public function submitAnswer(string $sessionId, int $questionId, ?string $selectedAnswer, int $timeLeft, bool $timeUp, ?string $idempotencyKey = null): array
    {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            if (! $this->antiCheat->claimIdempotencyKey('submit:'.$sessionId.':'.mb_substr($idempotencyKey, 0, 128))) {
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

            $answers = $session->answers ?? [];
            if (array_key_exists((string) $questionId, $answers)) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ถูกตอบไปแล้ว', 'error_code' => 'already_answered'];
            }

            $currentTimeLimit = self::timeLimitForMode($session->mode);
            $timing = $this->antiCheat->evaluateTiming(
                session: $session,
                sessionData: $sessionData,
                questionId: $questionId,
                selectedAnswer: $selectedAnswer,
                clientTimeUp: $timeUp,
                timeLimit: $currentTimeLimit,
            );

            if ($timing['rejected']) {
                return [
                    'ok' => false,
                    'status' => $timing['status'],
                    'message' => $timing['message'],
                    'error_code' => $timing['error_code'],
                ];
            }

            $serverTimeUp = $timing['server_time_up'];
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
                'question_started_at' => now(),
                'question_extra_seconds' => 0,
            ];

            if ($gameCompleted) {
                $updateData['is_completed'] = true;
                $updateData['completed_at'] = now();
                $updateData['status'] = 'completed';
            }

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
                $this->leaderboard->recordRankingResult($session);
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
                'question_started_at' => now(),
                'question_extra_seconds' => 0,
            ];

            if ($gameCompleted) {
                $updateData['is_completed'] = true;
                $updateData['completed_at'] = now();
                $updateData['status'] = 'completed';
            }

            $affected = GameSession::where('id', $session->id)
                ->where('current_question_index', $currentIndex)
                ->update($updateData);

            if ($affected === 0) {
                return ['ok' => false, 'status' => 422, 'message' => 'คำถามนี้ถูกตอบไปแล้ว', 'error_code' => 'already_answered'];
            }

            $sessionData['question_started_at_ms'] = (int) round(now()->getPreciseTimestamp(3));
            Session::put("game_session_{$sessionId}", $sessionData);

            $session->current_question_index = $newIndex;

            if ($gameCompleted) {
                $session->is_completed = true;
                $session->status = 'completed';
            }

            if ($gameCompleted && $session->mode === 'ranking') {
                $this->leaderboard->recordRankingResult($session);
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

    public function buildResultsSummary(GameSession $session): array
    {
        $correctAnswers = $session->correct_answers;
        $totalQuestions = $session->total_questions;
        $accuracy = $totalQuestions > 0 ? round(($correctAnswers / $totalQuestions) * 100, 1) : 0;

        $helpersUsedCount = collect($session->helpers_used ?? [])->unique()->count();

        $timeUsed = $session->completed_at ?
            $session->completed_at->diffInSeconds($session->started_at) : 0;

        $averageTimePerQuestion = $totalQuestions > 0 ?
            round($timeUsed / $totalQuestions, 1) : 0;

        $leaderboardPosition = null;
        $totalPlayers = null;
        if ($session->mode === 'ranking') {
            $pos = $this->leaderboard->getPlayerPosition($session);
            $leaderboardPosition = $pos['position'];
            $totalPlayers = $pos['total_players'];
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

    private function buildQuestionAnswers(GameSession $session): array
    {
        $answers = collect($session->answers ?? []);

        if ($answers->isEmpty()) {
            return [];
        }

        $orderedAnswers = $answers->sortBy(fn (array $answer) => $answer['question_index'] ?? 0);
        $questionIds = $orderedAnswers->keys()->map(fn ($id) => (int) $id)->all();
        $questionsById = CacheService::getQuestionsByIds($questionIds);
        $timeLimit = self::timeLimitForMode($session->mode);

        return $orderedAnswers
            ->map(function (array $answer, string $questionId) use ($questionsById, $timeLimit) {
                $question = $questionsById[(int) $questionId] ?? null;
                $selectedAnswer = $answer['selected_answer'] ?? null;
                $correctAnswer = $answer['correct_answer'] ?? null;
                $timeLeft = $answer['time_left'] ?? null;

                return [
                    'question' => $question['question_text'] ?? ('คำถามที่ '.(($answer['question_index'] ?? 0) + 1)),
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
}

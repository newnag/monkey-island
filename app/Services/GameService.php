<?php

namespace App\Services;

use App\Models\GameSession;

/**
 * Slim facade preserving the GameService public API while delegating all
 * responsibilities to the modular QuizEngineService, AntiCheatService, and
 * LeaderboardService classes.
 */
class GameService
{
    public const TIME_GRACE_SECONDS = QuizEngineService::TIME_GRACE_SECONDS;

    public const EXTRA_TIME_SECONDS = QuizEngineService::EXTRA_TIME_SECONDS;

    public function __construct(private readonly QuizEngineService $quizEngine) {}

    public static function publicQuestion(array $questionData, int $questionNumber, int $totalQuestions, int $timeLimit): array
    {
        return QuizEngineService::publicQuestion($questionData, $questionNumber, $totalQuestions, $timeLimit);
    }

    public static function timeLimitForMode(string $mode): int
    {
        return QuizEngineService::timeLimitForMode($mode);
    }

    public function submitAnswer(string $sessionId, int $questionId, ?string $selectedAnswer, int $timeLeft, bool $timeUp, ?string $idempotencyKey = null): array
    {
        return $this->quizEngine->submitAnswer($sessionId, $questionId, $selectedAnswer, $timeLeft, $timeUp, $idempotencyKey);
    }

    public function skipQuestion(string $sessionId, int $questionId): array
    {
        return $this->quizEngine->skipQuestion($sessionId, $questionId);
    }

    public function buildResultsSummary(GameSession $session): array
    {
        return $this->quizEngine->buildResultsSummary($session);
    }
}

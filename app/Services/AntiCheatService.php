<?php

namespace App\Services;

use App\Models\GameSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Centralizes server-side anti-cheat checks:
 * - Idempotency key claiming (prevents duplicate concurrent submits/draws)
 * - Server-authoritative per-question timing enforcement (too fast & expired)
 */
class AntiCheatService
{
    public const TIME_GRACE_SECONDS = 3;

    public function extractIdempotencyKey(Request $request): ?string
    {
        $raw = $request->header('X-Idempotency-Key') ?? $request->input('idempotency_key');
        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);

        return $trimmed !== '' ? mb_substr($trimmed, 0, 128) : null;
    }

    public function claimIdempotencyKey(string $scopeKey): bool
    {
        $ttl = (int) config('game.idempotency_ttl_seconds', 60);

        return Cache::add("idempotency:{$scopeKey}", true, $ttl);
    }

    /**
     * Evaluate elapsed answer time against both minimum human latency and the
     * mode's server-enforced deadline.
     *
     * @param  array<string, mixed>  $sessionData
     * @return array{rejected: bool, server_time_up: bool, status?: int, message?: string, error_code?: string}
     */
    public function evaluateTiming(
        GameSession $session,
        array $sessionData,
        int $questionId,
        ?string $selectedAnswer,
        bool $clientTimeUp,
        int $timeLimit,
    ): array {
        $timeGraceSeconds = (int) config('game.time_grace_seconds', self::TIME_GRACE_SECONDS);
        $allowedSeconds = $timeLimit + (int) $session->question_extra_seconds + $timeGraceSeconds;
        $serverTimeUp = $clientTimeUp;

        if ($session->question_started_at) {
            $nowMs = (int) round(now()->getPreciseTimestamp(3));
            $startedAtMs = isset($sessionData['question_started_at_ms'])
                ? (int) $sessionData['question_started_at_ms']
                : (int) round($session->question_started_at->getPreciseTimestamp(3));
            $elapsedMs = $nowMs - $startedAtMs;

            $minAnswerMs = (int) config('game.min_answer_ms', 300);
            $shouldCheckMinTime = ! app()->runningUnitTests() || (bool) config('game.enforce_min_answer_in_tests', false);

            if ($shouldCheckMinTime && ! $clientTimeUp && $selectedAnswer !== null && $minAnswerMs > 0 && $elapsedMs >= 0 && $elapsedMs < $minAnswerMs) {
                Log::warning('anti_cheat.answer_too_fast', [
                    'session_id' => $session->session_id,
                    'question_id' => $questionId,
                    'elapsed_ms' => $elapsedMs,
                    'min_answer_ms' => $minAnswerMs,
                ]);

                return [
                    'rejected' => true,
                    'server_time_up' => false,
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

        return [
            'rejected' => false,
            'server_time_up' => $serverTimeUp,
        ];
    }
}

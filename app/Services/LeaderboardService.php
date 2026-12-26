<?php

namespace App\Services;

use App\Jobs\UpdateLeaderboardRanks;
use App\Models\GameSession;
use App\Models\Leaderboard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Handles leaderboard persistence, cached reads, and player rank lookups.
 */
class LeaderboardService
{
    public function getTopLeaderboard(string $mode = 'ranking', int|string|null $subjectId = null, int $limit = 100): Collection
    {
        return CacheService::getLeaderboard($mode, $subjectId, $limit);
    }

    /**
     * Persist a completed ranking-mode session's score to the leaderboard.
     */
    public function recordRankingResult(GameSession $session): void
    {
        Log::debug('LeaderboardService::recordRankingResult', [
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
            UpdateLeaderboardRanks::dispatch($session->subject_id, $session->mode)->afterCommit();
        }
    }

    /**
     * Compute a player's 1-based rank and total player count for a ranking session
     * using indexed COUNT queries instead of loading the entire leaderboard table.
     *
     * @return array{position: ?int, total_players: ?int}
     */
    public function getPlayerPosition(GameSession $session): array
    {
        $record = Leaderboard::where('player_id', $session->player_id)
            ->where('mode', 'ranking')
            ->where('subject_id', $session->subject_id)
            ->first();

        if (! $record) {
            return ['position' => null, 'total_players' => null];
        }

        $baseQuery = Leaderboard::where('mode', 'ranking')
            ->where('subject_id', $session->subject_id);

        $betterCount = (clone $baseQuery)
            ->where(function ($q) use ($record) {
                $q->where('score', '>', $record->score)
                    ->orWhere(function ($q2) use ($record) {
                        $q2->where('score', $record->score)
                            ->where('time_used', '<', $record->time_used);
                    });
            })
            ->count();

        $totalPlayers = $baseQuery->count();

        return [
            'position' => $betterCount + 1,
            'total_players' => $totalPlayers,
        ];
    }
}

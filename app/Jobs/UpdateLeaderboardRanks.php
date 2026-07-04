<?php

namespace App\Jobs;

use App\Models\Leaderboard;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Recompute `leaderboards.rank` for a given subject/mode scope after a
 * ranking-mode game finishes. Dispatched (never called inline) so
 * Leaderboard::updateRanks()'s driver-specific ranking query never blocks
 * the player-facing submit-answer response — see GameService::updateLeaderboard().
 *
 * Requires a running queue worker on production (`php artisan queue:work`);
 * see docs/DEPLOYMENT.md.
 */
class UpdateLeaderboardRanks implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ?int $subjectId,
        public readonly string $mode,
    ) {}

    public function handle(): void
    {
        Leaderboard::updateRanks($this->subjectId, $this->mode);
    }
}

<?php

namespace Tests\Feature\Leaderboard;

use App\Models\Leaderboard;
use Database\Factories\LeaderboardFactory;
use Database\Factories\PlayerFactory;
use Database\Factories\SubjectFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for Leaderboard::updateRanks(). The test DB is SQLite, so this
 * exercises the SQLite/PostgreSQL branch (batch CASE-based UPDATE), not the
 * MySQL user-variable branch — see the method's own driver check.
 */
class LeaderboardRanksTest extends TestCase
{
    use RefreshDatabase;

    public function test_ranks_are_ordered_by_score_desc_then_time_taken_asc(): void
    {
        $subject = SubjectFactory::new()->create();

        // Same subject/mode so they're all ranked against each other.
        // Intentionally created out of final-rank order.
        $secondPlace = LeaderboardFactory::new()->for($subject, 'subject')->create([
            'mode' => 'ranking', 'score' => 8, 'time_taken' => 50,
        ]);
        $firstPlaceFaster = LeaderboardFactory::new()->for($subject, 'subject')->create([
            'mode' => 'ranking', 'score' => 10, 'time_taken' => 40,
        ]);
        $firstPlaceSlower = LeaderboardFactory::new()->for($subject, 'subject')->create([
            'mode' => 'ranking', 'score' => 10, 'time_taken' => 60,
        ]);
        $lastPlace = LeaderboardFactory::new()->for($subject, 'subject')->create([
            'mode' => 'ranking', 'score' => 3, 'time_taken' => 20,
        ]);

        Leaderboard::updateRanks($subject->id, 'ranking');

        // score 10 beats score 8 beats score 3. Between the two score-10
        // rows, the faster time_taken (40s) ranks above the slower (60s).
        $this->assertSame(1, $firstPlaceFaster->fresh()->rank);
        $this->assertSame(2, $firstPlaceSlower->fresh()->rank);
        $this->assertSame(3, $secondPlace->fresh()->rank);
        $this->assertSame(4, $lastPlace->fresh()->rank);
    }

    public function test_ranks_are_scoped_to_the_given_subject_and_mode(): void
    {
        $subjectA = SubjectFactory::new()->create();
        $subjectB = SubjectFactory::new()->create();

        $inSubjectA = LeaderboardFactory::new()->for($subjectA, 'subject')->create([
            'mode' => 'ranking', 'score' => 5, 'time_taken' => 30,
        ]);
        $inSubjectB = LeaderboardFactory::new()->for($subjectB, 'subject')->create([
            'mode' => 'ranking', 'score' => 1, 'time_taken' => 10,
        ]);

        Leaderboard::updateRanks($subjectA->id, 'ranking');

        $this->assertSame(1, $inSubjectA->fresh()->rank);
        $this->assertNull($inSubjectB->fresh()->rank, 'A row outside the requested subject/mode scope must not be touched.');
    }

    public function test_ranks_can_be_recomputed_after_a_score_changes(): void
    {
        $subject = SubjectFactory::new()->create();

        $player = LeaderboardFactory::new()->for($subject, 'subject')->create([
            'mode' => 'ranking', 'score' => 1, 'time_taken' => 10,
        ]);
        $leader = LeaderboardFactory::new()->for($subject, 'subject')->create([
            'mode' => 'ranking', 'score' => 5, 'time_taken' => 10,
        ]);

        Leaderboard::updateRanks($subject->id, 'ranking');
        $this->assertSame(2, $player->fresh()->rank);
        $this->assertSame(1, $leader->fresh()->rank);

        // Player overtakes the leader.
        $player->update(['score' => 9]);
        Leaderboard::updateRanks($subject->id, 'ranking');

        $this->assertSame(1, $player->fresh()->rank);
        $this->assertSame(2, $leader->fresh()->rank);
    }

    public function test_update_ranks_with_null_subject_id_only_touches_mixed_subject_rows(): void
    {
        // Ranking mode leaderboard rows created from GameService::updateLeaderboard()
        // use subject_id = null (mixed-subject sessions). Verify updateRanks()'s
        // "subject_id IS NULL" branch works on SQLite.
        $player = PlayerFactory::new()->create();

        $mixedSubjectRow = Leaderboard::create([
            'player_id' => $player->id,
            'game_session_id' => \Database\Factories\GameSessionFactory::new()->create()->id,
            'subject_id' => null,
            'mode' => 'ranking',
            'score' => 7,
            'correct_answers' => 7,
            'total_questions' => 25,
            'time_taken' => 100,
            'time_used' => 100,
            'accuracy' => 28.0,
        ]);

        $namedSubject = SubjectFactory::new()->create();
        $namedSubjectRow = LeaderboardFactory::new()->for($namedSubject, 'subject')->create([
            'mode' => 'ranking', 'score' => 100, 'time_taken' => 1,
        ]);

        Leaderboard::updateRanks(null, 'ranking');

        $this->assertSame(1, $mixedSubjectRow->fresh()->rank);
        $this->assertNull($namedSubjectRow->fresh()->rank);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Consolidate `game_sessions.score` / `game_sessions.total_score`
     * (docs/ANALYSIS.md §4 "Schema ซ้ำ").
     *
     * `score` was the original running-score column
     * (2025_08_27_071530_create_game_sessions_table.php). `total_score` was
     * added alongside it later (2025_08_28_054504) and, since the T3.3
     * server-authoritative refactor, is the *only* column
     * App\Services\GameService actually reads/writes — `score` has been
     * dead weight ever since.
     *
     * Production rows created before that refactor shipped may still carry
     * their real, final score only in `score` (with `total_score` left at
     * its unused default of 0), so that value is copied across before the
     * column is dropped — no historical score is lost.
     */
    public function up(): void
    {
        // Only copies when `score` is strictly greater than `total_score` —
        // i.e. exactly the legacy-row case described above. A plain
        // overwrite would incorrectly clobber rows completed *after* the
        // refactor, where `total_score` is already authoritative and `score`
        // is stuck at its unused default of 0.
        DB::table('game_sessions')
            ->whereColumn('score', '>', 'total_score')
            ->update(['total_score' => DB::raw('score')]);

        // No index covers `score` on game_sessions (see
        // 2026_01_31_000001_add_performance_indexes.php), so it can be
        // dropped directly — unlike leaderboards.subject_id
        // (2025_08_29_140352), there is no index to drop first.
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropColumn('score');
        });
    }

    /**
     * Reverse the migrations: recreate `score` and repopulate it from
     * `total_score` (the only source of truth left after up()).
     */
    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->integer('score')->default(0)->after('mode');
        });

        DB::table('game_sessions')->update(['score' => DB::raw('total_score')]);
    }
};

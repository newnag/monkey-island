<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leaderboards', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);

            // The original create_leaderboards_table migration created a composite
            // index ['subject_id', 'mode', 'score', 'time_taken']. SQLite's native
            // DROP COLUMN refuses to drop a column that is still referenced by an
            // index, so the index must be dropped explicitly first (MySQL silently
            // shrinks/drops the index instead, which is why this previously worked
            // there but not on SQLite).
            $table->dropIndex(['subject_id', 'mode', 'score', 'time_taken']);

            $table->dropColumn('subject_id');
        });

        Schema::table('leaderboards', function (Blueprint $table) {
            $table->foreignId('subject_id')->nullable()->after('game_session_id')->constrained()->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leaderboards', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropColumn('subject_id');
        });

        Schema::table('leaderboards', function (Blueprint $table) {
            $table->foreignId('subject_id')->after('game_session_id')->constrained()->onDelete('cascade');

            // Restore the original composite index dropped in up(), so a full
            // rollback truly mirrors the schema created by create_leaderboards_table.
            $table->index(['subject_id', 'mode', 'score', 'time_taken']);
        });
    }
};

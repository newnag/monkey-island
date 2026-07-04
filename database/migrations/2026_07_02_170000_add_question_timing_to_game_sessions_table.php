<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Server-authoritative per-question timing, backing the anti-cheat fix in
     * GameService: the client's `time_up` flag can no longer be trusted alone
     * (a modified client could simply never send it). `question_started_at` is
     * stamped every time the session's `current_question_index` advances (in
     * both submitAnswer() and skipQuestion()), and `question_extra_seconds`
     * accumulates the `extra_time` helper's bonus seconds for the *current*
     * question only, resetting to 0 alongside `question_started_at` on every
     * advance.
     */
    public function up(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->timestamp('question_started_at')->nullable()->after('current_question_index');
            $table->unsignedInteger('question_extra_seconds')->default(0)->after('question_started_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropColumn(['question_started_at', 'question_extra_seconds']);
        });
    }
};

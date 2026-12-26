<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->index('created_at', 'idx_game_sessions_created_at');
        });

        Schema::table('leaderboards', function (Blueprint $table) {
            $table->index(['player_id', 'mode', 'subject_id'], 'idx_leaderboards_player_mode_subject');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->index(['rarity', 'name'], 'idx_cards_rarity_name');
        });
    }

    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropIndex('idx_game_sessions_created_at');
        });

        Schema::table('leaderboards', function (Blueprint $table) {
            $table->dropIndex('idx_leaderboards_player_mode_subject');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dropIndex('idx_cards_rarity_name');
        });
    }
};

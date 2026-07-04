<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Map of JSON helper-name => legacy boolean column, shared by up()/down().
     *
     * @var array<string, string>
     */
    private const HELPER_COLUMNS = [
        'fifty_fifty' => 'helper_fifty_fifty',
        'ask_audience' => 'helper_ask_audience',
        'extra_time' => 'helper_extra_time',
        'skip' => 'helper_skip',
    ];

    /**
     * Consolidate the 4 `helper_*` boolean columns
     * (2025_08_28_054504_add_session_fields_to_game_sessions_table.php) into
     * the single `helpers_used` JSON column that has existed — unused — on
     * game_sessions since its original creation migration, whose own comment
     * already anticipated exactly this shape:
     * `// ['fifty_fifty', 'ask_audience', 'extra_time', 'skip']`
     * (docs/ANALYSIS.md §4 "Schema ซ้ำ").
     *
     * Every `helper_*` boolean that is truthy on a row is migrated into that
     * row's `helpers_used` array before the 4 columns are dropped, so no
     * "which helpers has this player already used" state is lost for
     * in-progress or completed production sessions.
     */
    public function up(): void
    {
        DB::table('game_sessions')
            ->select(array_merge(['id', 'helpers_used'], array_values(self::HELPER_COLUMNS)))
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $helpersUsed = $this->decode($row->helpers_used);

                    foreach (self::HELPER_COLUMNS as $helperName => $column) {
                        if ($row->{$column} && ! in_array($helperName, $helpersUsed, true)) {
                            $helpersUsed[] = $helperName;
                        }
                    }

                    DB::table('game_sessions')
                        ->where('id', $row->id)
                        ->update(['helpers_used' => json_encode(array_values($helpersUsed))]);
                }
            });

        // No index covers any of the 4 helper_* columns on game_sessions
        // (see 2026_01_31_000001_add_performance_indexes.php), so they can be
        // dropped directly — unlike leaderboards.subject_id
        // (2025_08_29_140352), there is no index to drop first.
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropColumn(array_values(self::HELPER_COLUMNS));
        });
    }

    /**
     * Reverse the migrations: recreate the 4 boolean columns and repopulate
     * them from whatever `helpers_used` holds at rollback time.
     */
    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->boolean('helper_fifty_fifty')->default(false)->after('helpers_used');
            $table->boolean('helper_ask_audience')->default(false)->after('helper_fifty_fifty');
            $table->boolean('helper_extra_time')->default(false)->after('helper_ask_audience');
            $table->boolean('helper_skip')->default(false)->after('helper_extra_time');
        });

        DB::table('game_sessions')
            ->select(['id', 'helpers_used'])
            ->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $helpersUsed = $this->decode($row->helpers_used);

                    $updateData = [];
                    foreach (self::HELPER_COLUMNS as $helperName => $column) {
                        $updateData[$column] = in_array($helperName, $helpersUsed, true);
                    }

                    DB::table('game_sessions')->where('id', $row->id)->update($updateData);
                }
            });
    }

    /**
     * @return array<int, string>
     */
    private function decode(?string $json): array
    {
        $decoded = $json ? json_decode($json, true) : [];

        return is_array($decoded) ? $decoded : [];
    }
};

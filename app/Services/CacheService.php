<?php

namespace App\Services;

use App\Models\Card;
use App\Models\GameSession;
use App\Models\Leaderboard;
use App\Models\Player;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned Cache-Aside service.
 *
 * Uses per-domain monotonic version counters (`cache.version.<domain>`) baked
 * into every cache key so invalidating an entire domain (e.g. all leaderboard
 * combinations or all question chunks) is O(1) and works identically across
 * Redis, file, database, and array cache drivers without requiring Cache::tags().
 */
class CacheService
{
    public const SUBJECTS_ACTIVE = 'subjects.active';

    public const SUBJECTS_ALL = 'subjects.all';

    public const LEADERBOARD_PREFIX = 'leaderboard';

    public const CARDS_ALL = 'cards.all';

    public const CARDS_ACTIVE = 'cards.active';

    public const QUESTIONS_PREFIX = 'questions.by_id';

    public const DASHBOARD_SNAPSHOT = 'admin.dashboard.snapshot';

    public const TTL_SUBJECTS = 3600; // 1 hour

    public const TTL_CARDS = 3600; // 1 hour

    public const TTL_QUESTIONS = 1800; // 30 minutes

    public const TTL_LEADERBOARD = 300; // 5 minutes

    public const TTL_DASHBOARD = 120; // 2 minutes

    private const DOMAIN_SUBJECTS = 'subjects';

    private const DOMAIN_QUESTIONS = 'questions';

    private const DOMAIN_CARDS = 'cards';

    private const DOMAIN_LEADERBOARD = 'leaderboard';

    private const DOMAIN_DASHBOARD = 'dashboard';

    public static function versionFor(string $domain): int
    {
        return (int) Cache::rememberForever("cache.version.{$domain}", fn () => 1);
    }

    public static function bumpVersion(string $domain): int
    {
        $key = "cache.version.{$domain}";
        $next = self::versionFor($domain) + 1;
        Cache::forever($key, $next);

        return $next;
    }

    /**
     * Get cached active subjects with question count.
     */
    public static function getActiveSubjects(): Collection
    {
        $v = self::versionFor(self::DOMAIN_SUBJECTS);
        $key = self::SUBJECTS_ACTIVE.".v{$v}";

        return Cache::remember($key, self::TTL_SUBJECTS, function () {
            // whereHas แทน having เพราะ SQLite ไม่รองรับ HAVING บน alias โดยไม่มี GROUP BY
            return Subject::active()
                ->withCount('questions')
                ->whereHas('questions')
                ->get();
        });
    }

    /**
     * Get all subjects (for admin).
     */
    public static function getAllSubjects(): Collection
    {
        $v = self::versionFor(self::DOMAIN_SUBJECTS);
        $key = self::SUBJECTS_ALL.".v{$v}";

        return Cache::remember($key, self::TTL_SUBJECTS, function () {
            return Subject::withCount('questions')->get();
        });
    }

    /**
     * Get all cards sorted by rarity (portable ANSI SQL CASE — works on MySQL & SQLite).
     */
    public static function getAllCards(): Collection
    {
        $v = self::versionFor(self::DOMAIN_CARDS);
        $key = self::CARDS_ALL.".v{$v}";

        return Cache::remember($key, self::TTL_CARDS, function () {
            return Card::orderByRaw("CASE rarity WHEN 'legendary' THEN 1 WHEN 'epic' THEN 2 WHEN 'rare' THEN 3 ELSE 4 END")
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * Get active cards for gacha / catalog counts.
     */
    public static function getActiveCards(): Collection
    {
        $v = self::versionFor(self::DOMAIN_CARDS);
        $key = self::CARDS_ACTIVE.".v{$v}";

        return Cache::remember($key, self::TTL_CARDS, function () {
            return Card::active()
                ->orderByRaw("CASE rarity WHEN 'legendary' THEN 1 WHEN 'epic' THEN 2 WHEN 'rare' THEN 3 ELSE 4 END")
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * Cached question lookup by ID(s) to hydrate thin game sessions without
     * keeping ~12 KB of question payloads inside PHP session storage.
     *
     * @param  array<int>  $ids
     * @return array<int, array<string, mixed>>
     */
    public static function getQuestionsByIds(array $ids): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $ids)));
        if ($uniqueIds === []) {
            return [];
        }

        $v = self::versionFor(self::DOMAIN_QUESTIONS);
        $result = [];
        $missing = [];

        foreach ($uniqueIds as $id) {
            $cached = Cache::get(self::QUESTIONS_PREFIX.".v{$v}.{$id}");
            if (is_array($cached)) {
                $result[$id] = $cached;
            } else {
                $missing[] = $id;
            }
        }

        if ($missing !== []) {
            $rows = Question::whereIn('id', $missing)
                ->select(['id', 'subject_id', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'image_path'])
                ->with('subject:id,name')
                ->get();

            foreach ($rows as $q) {
                $payload = [
                    'id' => $q->id,
                    'subject_id' => $q->subject_id,
                    'subject_name' => $q->subject?->name,
                    'question_text' => $q->question_text,
                    'option_a' => $q->option_a,
                    'option_b' => $q->option_b,
                    'option_c' => $q->option_c,
                    'option_d' => $q->option_d,
                    'correct_answer' => $q->correct_answer,
                    'difficulty' => $q->difficulty ?? null,
                    'image_path' => $q->image_path,
                ];
                Cache::put(self::QUESTIONS_PREFIX.".v{$v}.{$q->id}", $payload, self::TTL_QUESTIONS);
                $result[$q->id] = $payload;
            }
        }

        return $result;
    }

    /**
     * Get cached leaderboard snapshot.
     */
    public static function getLeaderboard(string $mode = 'ranking', int|string|null $subjectId = null, int $limit = 100): Collection
    {
        $subjectId = ($subjectId !== null && $subjectId !== '') ? (int) $subjectId : null;
        $v = self::versionFor(self::DOMAIN_LEADERBOARD);
        $key = self::LEADERBOARD_PREFIX.".v{$v}.{$mode}.".($subjectId ?? 'all').".{$limit}";

        return Cache::remember($key, self::TTL_LEADERBOARD, function () use ($mode, $subjectId, $limit) {
            $query = Leaderboard::with(['player:id,nickname,player_code', 'subject:id,name'])
                ->where('mode', $mode)
                ->orderByDesc('score')
                ->orderBy('time_taken');

            if ($subjectId) {
                $query->where('subject_id', $subjectId);
            }

            return $query->limit($limit)->get();
        });
    }

    /**
     * Cached snapshot for the Admin Dashboard (reduces repeated aggregate queries).
     *
     * @return array<string, mixed>
     */
    public static function getDashboardSnapshot(): array
    {
        $v = self::versionFor(self::DOMAIN_DASHBOARD);
        $key = self::DASHBOARD_SNAPSHOT.".v{$v}";

        return Cache::remember($key, self::TTL_DASHBOARD, function () {
            $stats = [
                'total_subjects' => Subject::count(),
                'total_questions' => Question::count(),
                'total_players' => Player::count(),
                'total_games' => GameSession::count(),
                'games_today' => GameSession::where('created_at', '>=', today())->count(),
            ];

            $recentGames = GameSession::with(['player:id,nickname,player_code', 'subject:id,name'])
                ->latest('id')
                ->limit(10)
                ->get();

            $popularSubjects = Subject::withCount('gameSessions')
                ->orderByDesc('game_sessions_count')
                ->limit(5)
                ->get();

            $topPlayers = Leaderboard::with('player:id,nickname,player_code')
                ->select('player_id')
                ->selectRaw('MAX(score) as best_score')
                ->selectRaw('MIN(time_taken) as best_time')
                ->groupBy('player_id')
                ->orderByDesc('best_score')
                ->orderBy('best_time')
                ->limit(10)
                ->get();

            return compact('stats', 'recentGames', 'popularSubjects', 'topPlayers');
        });
    }

    /**
     * Clear subject & question & dashboard caches when subjects/questions change.
     */
    public static function clearSubjectCache(?int $subjectId = null): void
    {
        self::bumpVersion(self::DOMAIN_SUBJECTS);
        self::bumpVersion(self::DOMAIN_QUESTIONS);
        self::bumpVersion(self::DOMAIN_DASHBOARD);
    }

    public static function clearCardCache(): void
    {
        self::bumpVersion(self::DOMAIN_CARDS);
    }

    public static function clearLeaderboardCache(?string $mode = null, ?int $subjectId = null): void
    {
        self::bumpVersion(self::DOMAIN_LEADERBOARD);
        self::bumpVersion(self::DOMAIN_DASHBOARD);
    }

    public static function clearDashboardCache(): void
    {
        self::bumpVersion(self::DOMAIN_DASHBOARD);
    }

    public static function clearAllCache(): void
    {
        self::clearSubjectCache();
        self::clearCardCache();
        self::clearLeaderboardCache();
    }
}

<?php

namespace Tests\Feature\Performance;

use App\Models\Card;
use App\Models\GameSession;
use App\Models\Leaderboard;
use App\Models\Player;
use App\Models\PlayerCard;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\AntiCheatService;
use App\Services\CacheService;
use App\Services\GachaService;
use App\Services\GameSessionService;
use App\Services\LeaderboardService;
use App\Services\QuizEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase2PerformanceCachingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_thin_session_stores_only_question_ids_and_option_map_not_full_text(): void
    {
        $subject = Subject::create([
            'name' => 'Math Thin Session',
            'description' => 'Test subject',
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Question::create([
                'subject_id' => $subject->id,
                'question_text' => str_repeat("Long question body #{$i} ", 20),
                'option_a' => "Option A {$i}",
                'option_b' => "Option B {$i}",
                'option_c' => "Option C {$i}",
                'option_d' => "Option D {$i}",
                'correct_answer' => 'a',
                'status' => true,
            ]);
        }

        $player = Player::create([
            'player_code' => '9988776655',
            'nickname' => 'ThinTester',
        ]);

        $sessionService = app(GameSessionService::class);
        $gameSession = $sessionService->startSingleSubjectGame($player->id, $subject, 'single');

        $this->assertNotNull($gameSession);

        $state = $sessionService->getState($gameSession->session_id);
        $this->assertIsArray($state);
        $this->assertCount(10, $state['questions']);

        foreach ($state['questions'] as $entry) {
            $this->assertArrayHasKey('id', $entry);
            $this->assertArrayHasKey('option_map', $entry);
            $this->assertArrayHasKey('shuffled_correct_answer', $entry);
            $this->assertArrayNotHasKey('question_text', $entry);
            $this->assertArrayNotHasKey('option_a', $entry);
            $this->assertArrayNotHasKey('option_b', $entry);
        }

        // Hydrated public question still has full text & options
        $hydrated = QuizEngineService::publicQuestion($state['questions'][0], 1, 10, 30);
        $this->assertStringContainsString('Long question body', $hydrated['question_text']);
        $this->assertNotEmpty($hydrated['option_a']);
        $this->assertArrayNotHasKey('shuffled_correct_answer', $hydrated);
    }

    public function test_versioned_cache_hits_on_second_call_and_invalidates_on_version_bump(): void
    {
        $subject = Subject::create([
            'name' => 'Science Cache',
            'description' => 'Cached subject',
            'status' => 'active',
        ]);

        $question = Question::create([
            'subject_id' => $subject->id,
            'question_text' => 'Initial Question Text',
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_answer' => 'a',
            'status' => true,
        ]);

        // 1. Subjects cache hit & invalidation
        $first = CacheService::getActiveSubjects();
        $this->assertCount(1, $first);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $second = CacheService::getActiveSubjects();
        $this->assertCount(0, DB::getQueryLog());
        $this->assertCount(1, $second);

        // Update DB + bump version -> fresh value returned
        $subject->update(['name' => 'Science Cache Updated']);
        CacheService::clearSubjectCache();
        $afterInvalidate = CacheService::getActiveSubjects();
        $this->assertSame('Science Cache Updated', $afterInvalidate->first()->name);

        // 2. Questions-by-ID cache hit & invalidation
        $qFirst = CacheService::getQuestionsByIds([$question->id]);
        $this->assertSame('Initial Question Text', $qFirst[$question->id]['question_text']);

        DB::flushQueryLog();
        $qSecond = CacheService::getQuestionsByIds([$question->id]);
        $this->assertCount(0, DB::getQueryLog());
        $this->assertSame('Initial Question Text', $qSecond[$question->id]['question_text']);

        $question->update(['question_text' => 'Updated Question Text']);
        CacheService::clearSubjectCache();
        $qThird = CacheService::getQuestionsByIds([$question->id]);
        $this->assertSame('Updated Question Text', $qThird[$question->id]['question_text']);

        // 3. Cards cache hit & invalidation
        $card = Card::create([
            'name' => 'Golden Monkey',
            'description' => 'Rare card',
            'rarity' => 'legendary',
            'image_path' => 'images/cards/gold.png',
            'drop_rate' => 5.0,
            'is_active' => true,
        ]);

        $cFirst = CacheService::getAllCards();
        $this->assertCount(1, $cFirst);

        DB::flushQueryLog();
        $cSecond = CacheService::getAllCards();
        $this->assertCount(0, DB::getQueryLog());

        $card->update(['name' => 'Platinum Monkey']);
        CacheService::clearCardCache();
        $this->assertSame('Platinum Monkey', CacheService::getAllCards()->first()->name);

        DB::disableQueryLog();
    }

    public function test_cards_collection_route_avoids_n_plus_one_queries(): void
    {
        $player = Player::create([
            'player_code' => '1122334455',
            'nickname' => 'Collector',
        ]);

        $rarities = ['legendary', 'epic', 'rare', 'common'];
        for ($i = 1; $i <= 12; $i++) {
            $card = Card::create([
                'name' => "Card #{$i}",
                'description' => "Desc {$i}",
                'rarity' => $rarities[$i % 4],
                'image_path' => "images/cards/c{$i}.png",
                'drop_rate' => 10.0,
                'is_active' => true,
            ]);
            PlayerCard::addToCollection($player->id, $card->id);
        }

        // Prime cache then measure collection route queries
        CacheService::getAllCards();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->withUnencryptedCookie('player_code', Crypt::encryptString($player->player_code))
            ->get(route('cards.collection'));

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertLessThanOrEqual(5, count($queries), 'Expected <= 5 queries on /cards/collection, got '.count($queries));
    }

    public function test_leaderboard_route_uses_cached_snapshot_without_n_plus_one(): void
    {
        $subject = Subject::create([
            'name' => 'History',
            'description' => 'History quiz',
            'status' => 'active',
        ]);

        Question::create([
            'subject_id' => $subject->id,
            'question_text' => 'Q1',
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_answer' => 'a',
            'status' => true,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            $player = Player::create([
                'player_code' => str_pad((string) (2000000000 + $i), 10, '0', STR_PAD_LEFT),
                'nickname' => "Player {$i}",
            ]);
            $gs = GameSession::create([
                'player_id' => $player->id,
                'subject_id' => $subject->id,
                'session_id' => "sess_lb_{$i}",
                'mode' => 'ranking',
                'total_questions' => 10,
                'total_score' => $i,
                'correct_answers' => $i,
                'is_completed' => true,
                'status' => 'completed',
                'started_at' => now()->subSeconds(60),
                'completed_at' => now(),
            ]);
            Leaderboard::create([
                'player_id' => $player->id,
                'subject_id' => $subject->id,
                'game_session_id' => $gs->id,
                'mode' => 'ranking',
                'score' => $i,
                'correct_answers' => $i,
                'total_questions' => 10,
                'time_taken' => 60 - $i,
                'time_used' => 60 - $i,
                'accuracy' => 100.0,
            ]);
        }

        // First call populates versioned cache
        $this->get(route('game.leaderboard'))->assertOk();

        // Second call must hit cache with minimal queries
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get(route('game.leaderboard'));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertLessThanOrEqual(2, count($queries), 'Expected <= 2 queries on warm /leaderboard, got '.count($queries));
    }

    public function test_admin_dashboard_uses_cached_snapshot_without_n_plus_one(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $subject = Subject::create([
            'name' => 'Geography',
            'description' => 'Geo',
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $player = Player::create([
                'player_code' => str_pad((string) (3000000000 + $i), 10, '0', STR_PAD_LEFT),
                'nickname' => "DashPlayer {$i}",
            ]);
            GameSession::create([
                'player_id' => $player->id,
                'subject_id' => $subject->id,
                'session_id' => "sess_dash_{$i}",
                'mode' => 'single',
                'total_questions' => 10,
                'status' => 'completed',
                'is_completed' => true,
                'started_at' => now()->subMinutes(5),
                'completed_at' => now(),
            ]);
        }

        // Cold request warms dashboard snapshot
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        // Warm request should not re-run aggregate or N+1 queries
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $response->assertOk();
        $this->assertLessThanOrEqual(4, count($queries), 'Expected <= 4 queries on warm /admin/dashboard, got '.count($queries));
    }

    public function test_modular_services_resolve_cleanly_from_container(): void
    {
        $this->assertInstanceOf(AntiCheatService::class, app(AntiCheatService::class));
        $this->assertInstanceOf(LeaderboardService::class, app(LeaderboardService::class));
        $this->assertInstanceOf(GachaService::class, app(GachaService::class));
        $this->assertInstanceOf(QuizEngineService::class, app(QuizEngineService::class));
    }
}

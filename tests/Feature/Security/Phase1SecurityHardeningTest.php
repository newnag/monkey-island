<?php

namespace Tests\Feature\Security;

use App\Exports\QuestionsExport;
use App\Models\AdminAuditLog;
use App\Models\Card;
use App\Models\GameSession;
use App\Models\Player;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Support\SpreadsheetSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Phase1SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }

    private function createPlayerWithCookie(string $nickname = 'Tester'): array
    {
        $player = Player::create([
            'player_code' => Player::generatePlayerCode(),
            'nickname' => $nickname,
            'ip_address' => '127.0.0.1',
        ]);

        return [$player, ['player_code' => Crypt::encryptString($player->player_code)]];
    }

    public function test_http_security_headers_are_present_and_hsts_is_https_only(): void
    {
        $httpResponse = $this->get('/');

        $httpResponse->assertHeader('X-Frame-Options', 'DENY');
        $httpResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $httpResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $httpResponse->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $this->assertNotNull($httpResponse->headers->get('Content-Security-Policy'));
        $csp = (string) $httpResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString('https://fonts.bunny.net', $csp);
        $this->assertStringContainsString('https://cdn.tailwindcss.com', $csp);
        $this->assertStringContainsString('https://code.jquery.com', $csp);
        $this->assertStringContainsString('https://cdn.datatables.net', $csp);
        $httpResponse->assertHeaderMissing('Strict-Transport-Security');

        $httpsResponse = $this->get('https://localhost/');
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_player_cookies_are_hardened_with_httponly_samesite_lax_and_secure_on_https(): void
    {
        $response = $this->post('https://localhost/nickname-setup', [
            'nickname' => 'SafePlayer',
        ]);

        $response->assertRedirect(route('home'));

        $cookies = collect($response->headers->getCookies())->keyBy(fn ($c) => $c->getName());
        $this->assertTrue($cookies->has('player_code'));
        $this->assertTrue($cookies->has('player_nickname'));

        foreach (['player_code', 'player_nickname'] as $name) {
            $cookie = $cookies->get($name);
            $this->assertTrue($cookie->isHttpOnly(), "{$name} must be HttpOnly");
            $this->assertTrue($cookie->isSecure(), "{$name} must be Secure on HTTPS");
            $this->assertSame('lax', strtolower((string) $cookie->getSameSite()), "{$name} must be SameSite=Lax");
        }
    }

    public function test_anti_cheat_rejects_abnormally_fast_answer_submissions(): void
    {
        config(['game.min_answer_ms' => 500, 'game.enforce_min_answer_in_tests' => true]);

        $subject = Subject::create([
            'name' => 'Math',
            'description' => 'Math subject',
            'max_questions' => 10,
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Question::create([
                'subject_id' => $subject->id,
                'question_text' => "Question {$i}?",
                'option_a' => 'A',
                'option_b' => 'B',
                'option_c' => 'C',
                'option_d' => 'D',
                'correct_answer' => 'a',
                'difficulty' => 'easy',
                'is_active' => true,
            ]);
        }

        [$player, $cookies] = $this->createPlayerWithCookie('FastBot');

        $startResponse = $this->withUnencryptedCookies($cookies)->post(route('game.start'), [
            'mode' => 'single',
            'subject_id' => $subject->id,
        ]);
        $startResponse->assertOk();

        $session = GameSession::where('player_id', $player->id)->latest('id')->firstOrFail();
        $sessionData = session("game_session_{$session->session_id}");
        $firstQuestionId = $sessionData['questions'][0]['id'];

        // Stamp question_started_at right now so elapsed < 500ms
        $session->update(['question_started_at' => now()]);

        $fastResponse = $this->withUnencryptedCookies($cookies)->postJson(route('game.submit-answer'), [
            'session_id' => $session->session_id,
            'question_id' => $firstQuestionId,
            'selected_answer' => 'option_a',
            'time_left' => 29,
            'time_up' => false,
        ]);

        $fastResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_code' => 'answer_too_fast',
            ]);

        // After legitimate thinking time, submission succeeds
        $this->travel(2)->seconds();

        $okResponse = $this->withUnencryptedCookies($cookies)->postJson(route('game.submit-answer'), [
            'session_id' => $session->session_id,
            'question_id' => $firstQuestionId,
            'selected_answer' => 'option_a',
            'time_left' => 28,
            'time_up' => false,
        ]);

        $okResponse->assertOk()->assertJson(['success' => true]);
    }

    public function test_idempotency_key_blocks_duplicate_quiz_submit_and_gacha_draws(): void
    {
        $subject = Subject::create([
            'name' => 'Science',
            'description' => 'Science subject',
            'max_questions' => 10,
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Question::create([
                'subject_id' => $subject->id,
                'question_text' => "Sci Q{$i}?",
                'option_a' => 'A',
                'option_b' => 'B',
                'option_c' => 'C',
                'option_d' => 'D',
                'correct_answer' => 'a',
                'difficulty' => 'easy',
                'is_active' => true,
            ]);
        }

        Card::create([
            'name' => 'Monkey King',
            'description' => 'Rare card',
            'rarity' => 'rare',
            'image_path' => 'cards/monkey-king.png',
            'drop_rate' => 100,
            'is_active' => true,
        ]);

        [$player, $cookies] = $this->createPlayerWithCookie('IdemPlayer');

        // 1. Quiz submit idempotency
        $this->withUnencryptedCookies($cookies)->post(route('game.start'), [
            'mode' => 'single',
            'subject_id' => $subject->id,
        ]);

        $session = GameSession::where('player_id', $player->id)->latest('id')->firstOrFail();
        $sessionData = session("game_session_{$session->session_id}");
        $firstQuestionId = $sessionData['questions'][0]['id'];

        $payload = [
            'session_id' => $session->session_id,
            'question_id' => $firstQuestionId,
            'selected_answer' => 'option_a',
            'time_left' => 25,
            'time_up' => false,
        ];

        $this->withUnencryptedCookies($cookies)
            ->withHeader('X-Idempotency-Key', 'quiz-req-001')
            ->postJson(route('game.submit-answer'), $payload)
            ->assertOk();

        $this->withUnencryptedCookies($cookies)
            ->withHeader('X-Idempotency-Key', 'quiz-req-001')
            ->postJson(route('game.submit-answer'), $payload)
            ->assertStatus(409)
            ->assertJson(['error_code' => 'duplicate_request']);

        // 2. Gacha single draw idempotency
        $this->withCredentials()
            ->withUnencryptedCookies($cookies)
            ->withHeader('X-Idempotency-Key', 'gacha-req-001')
            ->postJson(route('gacha.draw.single'))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->withCredentials()
            ->withUnencryptedCookies($cookies)
            ->withHeader('X-Idempotency-Key', 'gacha-req-001')
            ->postJson(route('gacha.draw.single'))
            ->assertStatus(409)
            ->assertJson(['error_code' => 'duplicate_request']);
    }

    public function test_excel_import_sanitizes_formula_injection_enforces_row_limit_and_logs_audit(): void
    {
        $admin = $this->createAdminUser();
        $subject = Subject::create([
            'name' => 'History',
            'description' => 'History subject',
            'max_questions' => 10,
            'status' => 'active',
        ]);

        // 1. Formula injection payload on CSV import
        $csv = implode("\n", [
            'question_text,option_a,option_b,option_c,option_d,correct_answer,difficulty',
            '=CMD|"/C calc"!A0,+2+3,-10,@SUM(A1:A2),Normal D,a,easy',
        ]);
        $file = UploadedFile::fake()->createWithContent('questions.csv', $csv);

        $response = $this->actingAs($admin)->post(route('admin.questions.import'), [
            'subject_id' => $subject->id,
            'file' => $file,
        ]);
        $response->assertRedirect();

        $imported = Question::where('subject_id', $subject->id)->firstOrFail();
        $this->assertFalse(str_starts_with($imported->question_text, '='));
        $this->assertFalse(str_starts_with($imported->option_a, '+'));
        $this->assertFalse(str_starts_with($imported->option_b, '-'));
        $this->assertFalse(str_starts_with($imported->option_c, '@'));

        $this->assertDatabaseHas('admin_audit_logs', [
            'user_id' => $admin->id,
            'action' => 'imported',
            'auditable_type' => 'question',
        ]);

        // 2. Export sanitizer prefixes formula-like strings with single quote
        $this->assertSame("'=SUM(A1:A2)", SpreadsheetSanitizer::sanitizeForExport('=SUM(A1:A2)'));
        $this->assertSame("'+1+2", SpreadsheetSanitizer::sanitizeForExport('+1+2'));
        $this->assertSame("'-5", SpreadsheetSanitizer::sanitizeForExport('-5'));
        $this->assertSame("'@evil", SpreadsheetSanitizer::sanitizeForExport('@evil'));
        $this->assertSame('Safe text', SpreadsheetSanitizer::sanitizeForExport('Safe text'));

        // Verify QuestionsExport::map uses sanitizer
        $rawQuestion = Question::create([
            'subject_id' => $subject->id,
            'question_text' => '=1+1',
            'option_a' => '+A',
            'option_b' => '-B',
            'option_c' => '@C',
            'option_d' => 'D',
            'correct_answer' => 'a',
            'difficulty' => 'easy',
            'is_active' => true,
        ]);
        $mapped = (new QuestionsExport($subject->id))->map($rawQuestion);
        $this->assertSame("'=1+1", $mapped[3]);
        $this->assertSame("'+A", $mapped[4]);
        $this->assertSame("'-B", $mapped[5]);
        $this->assertSame("'@C", $mapped[6]);

        // 3. Reject > 500 rows on CSV import
        $tooManyLines = ['question_text,option_a,option_b,option_c,option_d,correct_answer,difficulty'];
        for ($i = 1; $i <= 501; $i++) {
            $tooManyLines[] = "Q{$i},A,B,C,D,a,easy";
        }
        $bigFile = UploadedFile::fake()->createWithContent('too_many.csv', implode("\n", $tooManyLines));

        $this->actingAs($admin)
            ->post(route('admin.questions.import'), [
                'subject_id' => $subject->id,
                'file' => $bigFile,
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_admin_crud_records_audit_logs_and_non_admin_gets_403(): void
    {
        $admin = $this->createAdminUser();
        $nonAdmin = User::factory()->create(['email_verified_at' => now()]);

        // Non-admin gets 403 on admin import & export & subjects
        $this->actingAs($nonAdmin)->get(route('admin.questions.export'))->assertForbidden();
        $this->actingAs($nonAdmin)->post(route('admin.subjects.store'), [
            'name' => 'Forbidden',
            'max_questions' => 10,
            'status' => 'active',
        ])->assertForbidden();

        // Admin creates, updates, deletes a subject and audit logs are recorded
        $this->actingAs($admin)->post(route('admin.subjects.store'), [
            'name' => 'Geography',
            'description' => 'World maps',
            'max_questions' => 15,
            'status' => 'active',
        ])->assertRedirect(route('admin.subjects.index'));

        $subject = Subject::where('name', 'Geography')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.subjects.update', $subject), [
            'name' => 'Geography Updated',
            'description' => 'Updated',
            'max_questions' => 20,
            'status' => 'active',
        ])->assertRedirect(route('admin.subjects.index'));

        $this->actingAs($admin)->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'));

        $actions = AdminAuditLog::where('auditable_type', 'subject')
            ->where('user_id', $admin->id)
            ->pluck('action')
            ->all();

        $this->assertEquals(['created', 'updated', 'deleted'], $actions);
    }

    public function test_leftover_test_script_is_removed(): void
    {
        $this->assertFileDoesNotExist(base_path('test_question_shuffle.php'));
    }
}

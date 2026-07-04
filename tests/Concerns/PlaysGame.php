<?php

namespace Tests\Concerns;

use App\Models\Player;
use App\Models\Question;
use Database\Factories\PlayerFactory;

/**
 * Shared helpers for driving the server-authoritative game loop
 * (App\Services\GameService / App\Http\Controllers\GameController) through
 * real HTTP requests in feature tests.
 *
 * Two things make this non-trivial compared to a typical feature test:
 *
 * 1. The game keeps its per-session question list (including the *shuffled*
 *    options and the shuffled correct answer) in the PHP session, not the
 *    database. Because Laravel's test client does not automatically forward
 *    Set-Cookie headers from one response into the next request, we must
 *    manually capture and re-send both the `player_code` cookie and the
 *    framework session cookie across requests within a test — see
 *    rememberSessionCookie().
 * 2. The options are shuffled per-question, so tests can never assume
 *    `option_a` is "the correct one". Instead we always cross-reference the
 *    *text* of the option against the underlying Question row's
 *    `correct_answer` letter, which stays true regardless of how the
 *    options were reordered for display.
 */
trait PlaysGame
{
    /**
     * Create a Player, mark it as having completed nickname setup, and wire
     * up the `player_code` cookie (as GameController expects) for all
     * subsequent requests in the test. Also enables credentialed json/getJson
     * requests, since Laravel's test client omits cookies from those by
     * default unless withCredentials() has been called.
     *
     * `player_code` is sent via withUnencryptedCookie() rather than
     * withCookie(): the app now excludes this cookie name from Laravel's
     * automatic EncryptCookies handling and encrypts/decrypts it itself in
     * App\Services\PlayerCookieService (see that class's docblock), so
     * TestCase's default "auto-encrypt every cookie" behavior would wrap it
     * in a format the service never asked for. Sending the bare 10-digit
     * code here deliberately exercises the service's legacy-plaintext-cookie
     * fallback path (real returning players with a pre-encryption cookie),
     * which self-heals into an encrypted cookie on first use — see
     * PlayerCookieEncryptionTest for coverage of the normal encrypted path.
     */
    protected function playAsNewPlayer(): Player
    {
        $player = PlayerFactory::new()->create();

        $this->withCredentials();
        $this->withUnencryptedCookie('player_code', $player->player_code);

        return $player;
    }

    /**
     * Capture the (encrypted) session cookie set by the last response and
     * persist it as a default cookie so the PHP session — and therefore the
     * server-side question list GameService relies on — survives into the
     * next request of this test.
     */
    protected function rememberSessionCookie($response): void
    {
        $cookie = $response->getCookie(config('session.cookie'));

        if ($cookie !== null) {
            $this->withCookie(config('session.cookie'), $cookie->getValue());
        }
    }

    /**
     * Start a `single`/`mixed`/`fun` mode game for the given subject via the
     * real `POST /game/start` endpoint and return the new session_id.
     */
    protected function startGame(int $subjectId, string $mode = 'single'): string
    {
        $response = $this->postJson('/game/start', [
            'subject_id' => $subjectId,
            'mode' => $mode,
        ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->rememberSessionCookie($response);

        return $response->json('session_id');
    }

    /**
     * Start a `ranking` mode game via `POST /game/start-ranking`, following
     * the redirect it issues to `game.question`, and return the session_id.
     */
    protected function startRankingGame(): string
    {
        $response = $this->post('/game/start-ranking');
        $response->assertRedirect();
        $this->rememberSessionCookie($response);

        $location = $response->headers->get('Location');
        $sessionId = collect(explode('/', rtrim($location, '/')))->last();

        return $sessionId;
    }

    /**
     * Fetch the current question for a session via the real
     * `GET /game/question/{sessionId}` page and return the client-safe
     * question payload exactly as GameService::publicQuestion() built it
     * (i.e. never containing a correct-answer field).
     */
    protected function currentQuestionPayload(string $sessionId): array
    {
        $response = $this->get("/game/question/{$sessionId}");
        $response->assertOk();
        $this->rememberSessionCookie($response);

        return (array) $response->viewData('question');
    }

    /**
     * Given a client-safe question payload and the underlying Question
     * model it came from, determine which `option_x` key the correct
     * answer currently occupies (post-shuffle).
     */
    protected function correctOptionKeyFor(array $questionPayload, Question $question): string
    {
        $correctText = $question->{'option_'.$question->correct_answer};

        foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $key) {
            if (($questionPayload[$key] ?? null) === $correctText) {
                return $key;
            }
        }

        throw new \RuntimeException("Could not locate correct option for question id {$question->id} in payload.");
    }

    /**
     * Any option key other than the correct one, for submitting a
     * deliberately wrong answer.
     */
    protected function wrongOptionKeyFor(array $questionPayload, string $correctKey): string
    {
        foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $key) {
            if ($key !== $correctKey && ! empty($questionPayload[$key])) {
                return $key;
            }
        }

        throw new \RuntimeException('No wrong option available in payload.');
    }

    /**
     * POST /game/submit-answer for the given question/selected option.
     */
    protected function submitAnswer(string $sessionId, int $questionId, ?string $selectedAnswer, int $timeLeft = 15, bool $timeUp = false)
    {
        $response = $this->postJson('/game/submit-answer', [
            'session_id' => $sessionId,
            'question_id' => $questionId,
            'selected_answer' => $selectedAnswer,
            'time_left' => $timeLeft,
            'time_up' => $timeUp,
        ]);

        $this->rememberSessionCookie($response);

        return $response;
    }

    /**
     * POST /game/use-helper.
     */
    protected function useHelper(string $sessionId, string $helperType, int $questionId)
    {
        $response = $this->postJson('/game/use-helper', [
            'session_id' => $sessionId,
            'helper_type' => $helperType,
            'question_id' => $questionId,
        ]);

        $this->rememberSessionCookie($response);

        return $response;
    }
}

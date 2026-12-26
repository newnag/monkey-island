<?php

namespace App\Http\Controllers;

use App\Http\Requests\StartGameRequest;
use App\Http\Requests\SubmitAnswerRequest;
use App\Http\Requests\UseHelperRequest;
use App\Models\Player;
use App\Models\Subject;
use App\Services\CacheService;
use App\Services\GameService;
use App\Services\GameSessionService;
use App\Services\HelperService;
use App\Services\PlayerCookieService;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function __construct(
        private readonly GameService $gameService,
        private readonly GameSessionService $gameSessionService,
        private readonly HelperService $helperService,
        private readonly PlayerCookieService $playerCookies,
    ) {}

    public function welcome()
    {
        return $this->index();
    }

    public function index()
    {
        // Check if player has nickname
        if (! $this->playerHasNickname()) {
            return redirect()->route('player.nickname-setup');
        }

        // Generate player if not exists
        $playerId = $this->getOrCreatePlayer();
        $player = Player::find($playerId);

        // ใช้ cached subjects & cards (zero N+1)
        $subjects = CacheService::getActiveSubjects();
        $totalCards = CacheService::getAllCards()->count();
        $ownedCards = $player ? $player->playerCards()->count() : 0;
        $bestStreak = $player ? (int) $player->gameSessions()->where('is_completed', true)->max('correct_answers') : 0;

        $playerRank = null;
        if ($player) {
            $topRanking = CacheService::getLeaderboard('ranking', null, 100);
            $idx = $topRanking->search(fn ($row) => (int) $row->player_id === (int) $player->id);
            if ($idx !== false) {
                $playerRank = $idx + 1;
            }
        }

        $playerStats = [
            'nickname' => $player?->nickname ?? request()->cookie('player_nickname') ?? 'ผู้เล่น',
            'rank' => $playerRank,
            'owned_cards' => $ownedCards,
            'total_cards' => $totalCards,
            'best_streak' => $bestStreak,
        ];

        return view('game.index', compact('subjects', 'playerStats'));
    }

    public function play($mode)
    {
        $validModes = config('game.modes');

        if (! in_array($mode, $validModes)) {
            return redirect()->route('game.index')->with('error', 'โหมดไม่ถูกต้อง');
        }

        // For ranking mode, show special ranking start page
        if ($mode === 'ranking') {
            $availableSubjects = CacheService::getActiveSubjects();

            return view('game.ranking-start', compact('availableSubjects'));
        }

        // ใช้ cached subjects
        $subjects = CacheService::getActiveSubjects();
        $questionCount = $this->gameSessionService->questionCountForMode($mode);

        return view('game.play', compact('mode', 'subjects', 'questionCount'));
    }

    public function startRanking(Request $request)
    {
        // ใช้ cached subjects
        $subjects = CacheService::getActiveSubjects();
        $playerId = $this->getOrCreatePlayer();

        $result = $this->gameSessionService->startRankingGame($playerId, $subjects);

        if (! $result['session']) {
            return redirect()->route('game.index')->with('error', $result['error']);
        }

        return redirect()->route('game.question', $result['session']->session_id)
            ->with('success', 'โหมด Ranking เริ่มแล้ว! วิชาผสม: '.implode(', ', $result['subject_names']));
    }

    public function start(StartGameRequest $request)
    {
        $validated = $request->validated();

        $playerId = $this->getOrCreatePlayer();
        $subject = Subject::findOrFail($validated['subject_id']);

        $gameSession = $this->gameSessionService->startSingleSubjectGame($playerId, $subject, $validated['mode']);

        if (! $gameSession) {
            return back()->with('error', 'ข้อสอบไม่เพียงพอสำหรับโหมดนี้');
        }

        return response()->json([
            'success' => true,
            'session_id' => $gameSession->session_id,
            'redirect' => route('game.question', $gameSession->session_id),
        ]);
    }

    public function question($sessionId)
    {
        $session = $this->gameSessionService->findActiveSession($sessionId);

        if (! $session) {
            return redirect()->route('game.index')->with('error', 'ไม่พบเซสชันเกม');
        }

        $pageData = $this->gameSessionService->buildQuestionPageData($session);

        if (! $pageData) {
            return redirect()->route('game.index')->with('error', 'ไม่พบข้อมูลเกม');
        }

        if ($pageData['finished']) {
            $this->gameSessionService->completeGame($session);

            return redirect()->route('game.results', $session->session_id);
        }

        $question = $pageData['question'];
        $currentQuestionIndex = $pageData['currentQuestionIndex'];
        $timeLimit = $pageData['timeLimit'];
        $totalQuestions = $session->total_questions;
        $mode = $session->mode;
        $player = $session->player;

        // Get helpers used. `helpers_used` (JSON array of helper-type
        // strings, e.g. ['fifty_fifty', 'skip']) replaced the 4 individual
        // `helper_*` boolean columns in T4.6 — remapped here into the same
        // boolean-per-helper shape the view/public/js/game-question.js
        // frontend contract already expects, so neither had to change.
        $helpersUsedList = $session->helpers_used ?? [];
        $helpersUsed = [
            'fifty_fifty' => in_array('fifty_fifty', $helpersUsedList, true),
            'ask_audience' => in_array('ask_audience', $helpersUsedList, true),
            'extra_time' => in_array('extra_time', $helpersUsedList, true),
            'skip' => in_array('skip', $helpersUsedList, true),
        ];

        return view('game.question', compact(
            'session',
            'question',
            'currentQuestionIndex',
            'totalQuestions',
            'timeLimit',
            'helpersUsed',
            'mode',
            'player',
            'sessionId'
        ));
    }

    public function leaderboard(Request $request)
    {
        $subjectId = $request->get('subject');
        $mode = $request->get('mode', 'ranking');

        // ใช้ cached leaderboard data
        $leaderboards = CacheService::getLeaderboard($mode, $subjectId, 100);

        // ใช้ cached subjects
        $subjects = CacheService::getActiveSubjects();

        return view('game.leaderboard', compact('leaderboards', 'subjects', 'subjectId', 'mode'));
    }

    // API endpoints for game interactions
    public function submitAnswer(SubmitAnswerRequest $request)
    {
        $validated = $request->validated();

        // All correctness/scoring logic is server-authoritative and lives in
        // GameService — the client only ever supplies which option it picked.
        $idempotencyKey = $request->header('X-Idempotency-Key') ?? $request->input('idempotency_key');
        $result = $this->gameService->submitAnswer(
            sessionId: $validated['session_id'],
            questionId: (int) $validated['question_id'],
            selectedAnswer: $validated['selected_answer'] ?? null,
            timeLeft: (int) $validated['time_left'],
            timeUp: (bool) ($validated['time_up'] ?? false),
            idempotencyKey: is_string($idempotencyKey) ? trim($idempotencyKey) : null,
        );

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'error_code' => $result['error_code'] ?? null,
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'correct' => $result['correct'],
            'correct_answer' => $result['correct_answer'],
            'points_earned' => $result['points_earned'],
            'score' => $result['score'],
            'question_number' => $result['question_number'],
            'total_questions' => $result['total_questions'],
            'finished' => $result['finished'],
            'time_expired' => $result['time_expired'] ?? false,
            'next_question' => $result['next_question'],
            'redirect_url' => $result['redirect_url'],
            'message' => $result['correct'] ? 'ตอบถูก!' : 'ตอบผิด!',
        ]);
    }

    public function useHelper(UseHelperRequest $request)
    {
        $validated = $request->validated();

        $result = $this->helperService->use(
            $validated['session_id'],
            $validated['helper_type'],
            (int) $validated['question_id'],
        );

        return response()->json($result['body'], $result['status']);
    }

    public function quitGame(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
        ]);

        $this->gameSessionService->quit($request->session_id);

        return response()->json(['success' => true]);
    }

    public function nextQuestion($sessionId)
    {
        return redirect()->route('game.question', $sessionId);
    }

    public function results($sessionId)
    {
        $session = $this->gameSessionService->findCompletedSession($sessionId);

        if (! $session) {
            return redirect()->route('game.index')->with('error', 'ไม่พบผลเกม');
        }

        $summary = $this->gameService->buildResultsSummary($session);

        return view('game.results', array_merge(compact('session'), $summary));
    }

    private function playerHasNickname()
    {
        $player = $this->currentPlayer();

        return $player && ! empty($player->nickname);
    }

    private function getOrCreatePlayer()
    {
        $player = $this->currentPlayer();

        if ($player) {
            return $player->id;
        }

        // Should not reach here if nickname setup is properly enforced
        // But create player anyway with empty nickname as fallback
        $player = Player::create([
            'player_code' => Player::generatePlayerCode(),
            'nickname' => null,
            'ip_address' => request()->ip(),
        ]);

        $this->playerCookies->issue($player);

        return $player->id;
    }
}

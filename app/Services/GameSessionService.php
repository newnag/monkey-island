<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * Builds and manages App\Models\GameSession rows plus the accompanying
 * per-session PHP-session state (the shuffled question list, running score,
 * etc). Score/current-question-pointer bookkeeping for an *in-progress*
 * answer, however, stays server-authoritative on the GameSession row itself
 * and is owned by App\Services\GameService — this class is only responsible
 * for creating sessions and reading/writing/tearing down the PHP-session
 * state around them.
 */
class GameSessionService
{
    public function questionCountForMode(string $mode): int
    {
        return (int) config("game.question_counts.{$mode}", config('game.question_counts.default', 10));
    }

    /**
     * Build a single-subject game session (single/mixed/fun mode, or
     * ranking started directly against one subject). Returns null when
     * there are not enough active questions for this subject/mode.
     */
    public function startSingleSubjectGame(int $playerId, Subject $subject, string $mode): ?GameSession
    {
        $questionCount = $this->questionCountForMode($mode);

        $questions = Question::where('subject_id', $subject->id)
            ->active()
            ->select(['id', 'subject_id', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'image_path'])
            ->with('subject:id,name')
            ->inRandomOrder()
            ->limit($questionCount)
            ->get();

        if ($questions->count() < $questionCount) {
            return null;
        }

        $gameSession = GameSession::create([
            'player_id' => $playerId,
            'subject_id' => $subject->id,
            'session_id' => uniqid('game_', true),
            'mode' => $mode,
            'total_questions' => $questions->count(),
            'status' => 'active',
            'started_at' => now(),
            'question_started_at' => now(),
        ]);

        $this->putState($gameSession->session_id, $this->buildInitialState($questions, includeSubjectName: false));

        return $gameSession;
    }

    /**
     * Build a mixed-subject `ranking` mode session across every active
     * subject that has questions.
     *
     * @return array{session: ?GameSession, error: ?string, subject_names: array<string>}
     */
    public function startRankingGame(int $playerId, Collection $subjects): array
    {
        if ($subjects->isEmpty()) {
            return ['session' => null, 'error' => 'ไม่มีวิชาที่มีข้อสอบสำหรับโหมด Ranking', 'subject_names' => []];
        }

        $totalQuestions = $this->questionCountForMode('ranking');
        [$finalQuestions, $subjectNames] = $this->selectRankingQuestions($subjects, $totalQuestions);

        if ($finalQuestions->count() < 10) {
            return ['session' => null, 'error' => 'ข้อสอบไม่เพียงพอสำหรับโหมด Ranking (ต้องการอย่างน้อย 10 ข้อ)', 'subject_names' => []];
        }

        $gameSession = GameSession::create([
            'player_id' => $playerId,
            'subject_id' => null, // Mixed subjects
            'session_id' => uniqid('game_', true),
            'mode' => 'ranking',
            'total_questions' => $finalQuestions->count(),
            'status' => 'active',
            'started_at' => now(),
            'question_started_at' => now(),
        ]);

        $this->putState($gameSession->session_id, $this->buildInitialState($finalQuestions, includeSubjectName: true));

        return ['session' => $gameSession, 'error' => null, 'subject_names' => $subjectNames];
    }

    /**
     * Fetch, sample, and cap the question pool for ranking mode across every
     * given subject.
     *
     * Randomization happens exactly once per concern instead of the previous
     * implementation's double shuffle (a DB-level `inRandomOrder()` sort
     * immediately followed by a full collection `->shuffle()`): a per-subject
     * `shuffle()->take()` picks each subject's random subset (this also
     * fully randomizes that subject's internal order, making a prior
     * DB-level random sort redundant), then exactly one final shuffle
     * interleaves the different subjects' blocks together into the order
     * actually presented to the player.
     *
     * @return array{0: Collection, 1: array<string>}
     */
    private function selectRankingQuestions(Collection $subjects, int $totalQuestions): array
    {
        $subjectIds = $subjects->pluck('id')->toArray();
        $questionsPerSubject = intval($totalQuestions / $subjects->count());
        $remainingQuestions = $totalQuestions % $subjects->count();

        // Single query for every candidate question across all subjects,
        // grouped in PHP afterwards — avoids one query per subject.
        $questionsBySubject = Question::whereIn('subject_id', $subjectIds)
            ->active()
            ->with('subject:id,name')
            ->get()
            ->groupBy('subject_id');

        $allQuestions = collect();
        $subjectNames = [];

        foreach ($subjects as $index => $subject) {
            $questionsToTake = $questionsPerSubject;

            // Add remaining questions to first few subjects
            if ($index < $remainingQuestions) {
                $questionsToTake++;
            }

            $questions = $questionsBySubject->get($subject->id, collect())
                ->shuffle()
                ->take($questionsToTake);

            if ($questions->count() > 0) {
                $allQuestions = $allQuestions->merge($questions);
                $subjectNames[] = $subject->name;
            }
        }

        // The only shuffle needed to randomize the final cross-subject
        // presentation order (per-subject order/subset was already
        // randomized above).
        $finalQuestions = $allQuestions->shuffle()->take($totalQuestions);

        return [$finalQuestions, $subjectNames];
    }

    /**
     * Shuffle each question's options once and build the PHP-session-ready
     * question list plus fresh game-progress state.
     *
     * @param  Collection<int, Question>  $questions
     */
    private function buildInitialState(Collection $questions, bool $includeSubjectName): array
    {
        $questionsWithShuffledOptions = [];

        foreach ($questions as $q) {
            $shuffledData = $q->getShuffledOptionsAndCorrectAnswer();

            $entry = [
                'id' => $q->id,
                'question_text' => $q->question_text,
                'option_a' => $shuffledData['options']['option_a'],
                'option_b' => $shuffledData['options']['option_b'],
                'option_c' => $shuffledData['options']['option_c'],
                'option_d' => $shuffledData['options']['option_d'],
                'original_correct_answer' => $q->correct_answer,
                'shuffled_correct_answer' => $shuffledData['correct_answer'],
                'difficulty' => $q->difficulty,
                'image_path' => $q->image_path,
            ];

            if ($includeSubjectName) {
                $entry['subject_name'] = $q->subject->name;
            }

            $questionsWithShuffledOptions[] = $entry;
        }

        return [
            'questions' => $questionsWithShuffledOptions,
            'current_question' => 0,
            'score' => 0,
            'correct_answers' => 0,
            'answers' => [],
            'helpers_used' => [],
            'start_time' => time(),
        ];
    }

    public function getState(string $sessionId): ?array
    {
        return Session::get("game_session_{$sessionId}");
    }

    public function putState(string $sessionId, array $state): void
    {
        if (! isset($state['question_started_at_ms'])) {
            $state['question_started_at_ms'] = (int) round(now()->getPreciseTimestamp(3));
        }

        Session::put("game_session_{$sessionId}", $state);
    }

    public function forgetState(string $sessionId): void
    {
        Session::forget("game_session_{$sessionId}");
    }

    /**
     * The session for an in-progress game (used by the question page).
     */
    public function findActiveSession(string $sessionId): ?GameSession
    {
        return GameSession::with(['player', 'subject'])
            ->where('session_id', $sessionId)
            ->where('is_completed', false)
            ->first();
    }

    /**
     * The session for a finished game (used by the results page).
     */
    public function findCompletedSession(string $sessionId): ?GameSession
    {
        return GameSession::with(['player', 'subject'])
            ->where('session_id', $sessionId)
            ->where('is_completed', true)
            ->first();
    }

    /**
     * Build the view-ready payload for GET /game/question/{sessionId}.
     *
     * Returns null when the PHP-session question list is missing (caller
     * should treat this the same as "session not found"). Returns
     * `['finished' => true]` when every question has already been answered,
     * so the caller can mark the session completed and redirect.
     */
    public function buildQuestionPageData(GameSession $session): ?array
    {
        $state = $this->getState($session->session_id);

        if (! $state || ! isset($state['questions'])) {
            return null;
        }

        $questions = $state['questions'];
        $currentQuestionIndex = $session->current_question_index;

        if ($currentQuestionIndex >= count($questions)) {
            return ['finished' => true];
        }

        $timeLimit = GameService::timeLimitForMode($session->mode);
        $questionData = $questions[$currentQuestionIndex];

        // Build a client-safe question object: never expose correct-answer
        // fields (shuffled_correct_answer / original_correct_answer) to the view.
        $question = (object) GameService::publicQuestion(
            $questionData,
            $currentQuestionIndex + 1,
            $session->total_questions,
            $timeLimit
        );

        return [
            'finished' => false,
            'question' => $question,
            'currentQuestionIndex' => $currentQuestionIndex,
            'timeLimit' => $timeLimit,
        ];
    }

    public function completeGame(GameSession $session): void
    {
        $session->update([
            'is_completed' => true,
            'completed_at' => now(),
            'status' => 'completed',
        ]);
    }

    public function quit(string $sessionId): void
    {
        GameSession::where('session_id', $sessionId)->update([
            'is_completed' => true,
            'status' => 'quit',
            'completed_at' => now(),
        ]);
    }
}

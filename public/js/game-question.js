// Game Question — Alpine.js component
//
// Registered as a plain global function so it can be referenced from
// `x-data="gameQuestion(@js($initialData))"` in resources/views/game/question.blade.php.
// This file is loaded as a classic (non-module) script via @push('scripts') at the
// bottom of the page, so it executes and defines window.gameQuestion before the
// deferred Alpine bundle (resources/js/app.js, loaded via @vite as type="module")
// runs Alpine.start() and scans the DOM for x-data.
//
// Client contract: this file must stay in sync with the JSON shapes returned by
// GameController::submitAnswer() / useHelper() (see app/Services/GameService.php).
// It never computes correctness itself — it only renders whatever the server
// already decided (`data.correct`, `data.correct_answer`, `data.score`, ...).

function gameQuestion(config) {
    return {
        // --- Static/session config (does not change between questions) ---
        sessionId: config.sessionId,
        csrfToken: config.csrfToken,
        mode: config.mode,
        totalQuestions: config.totalQuestions,
        storageBaseUrl: config.storageBaseUrl,
        helpersUsed: { ...config.helpersUsed },

        // --- Per-question state ---
        question: { ...config.question },
        currentQuestionNumber: config.currentQuestionNumber,
        timeLimit: config.timeLimit,
        timeLeft: config.timeLimit,
        score: config.score,

        selectedAnswer: null,
        hiddenOptions: [],
        audiencePercentages: null,

        // --- Request lifecycle flags ---
        submitting: false, // waiting for /game/submit-answer response
        skipping: false, // waiting for /game/use-helper (skip) response
        revealed: false, // response received, showing correct/wrong feedback
        locked: false, // terminal state (quitting / redirecting / fatal error) — stop everything

        // --- Result of the most recently answered question (for the modal) ---
        lastCorrect: null,
        lastPointsEarned: 0,
        correctAnswer: null,
        pendingNextQuestion: null,
        pendingFinished: false,
        pendingRedirectUrl: null,

        timerInterval: null,

        init() {
            this.startTimer();
            document.addEventListener('keydown', (e) => this.handleKeydown(e));
        },

        // ---------------------------------------------------------------
        // Derived/computed helpers
        // ---------------------------------------------------------------
        get visibleOptions() {
            return ['option_a', 'option_b', 'option_c', 'option_d']
                .map((key, index) => ({ key, index, text: this.question[key] }))
                .filter((opt) => opt.text !== null && opt.text !== undefined && opt.text !== '');
        },

        get imageUrl() {
            if (!this.question.image_path) return null;
            return `${this.storageBaseUrl}/${this.question.image_path}`;
        },

        get progressPercent() {
            return Math.round((this.currentQuestionNumber / this.totalQuestions) * 100);
        },

        get ringOffset() {
            const circumference = 2 * Math.PI * 26;
            return circumference * (1 - this.currentQuestionNumber / this.totalQuestions);
        },

        get interactionLocked() {
            return this.submitting || this.skipping || this.revealed || this.locked;
        },

        optionLetter(key) {
            return key.replace('option_', '').toUpperCase();
        },

        optionClasses(key) {
            const classes = [];

            if (this.hiddenOptions.includes(key)) {
                classes.push('disabled-option');
            }

            if (this.revealed) {
                if (key === this.correctAnswer) {
                    classes.push('correct');
                } else if (key === this.selectedAnswer && key !== this.correctAnswer) {
                    classes.push('wrong');
                }
            } else if (key === this.selectedAnswer) {
                classes.push('selected');
            }

            return classes.join(' ');
        },

        audiencePercent(key) {
            return this.audiencePercentages && this.audiencePercentages[key] !== undefined
                ? this.audiencePercentages[key]
                : 0;
        },

        // ---------------------------------------------------------------
        // Answer selection
        // ---------------------------------------------------------------
        selectAnswer(key) {
            if (this.interactionLocked) return;
            if (this.hiddenOptions.includes(key)) return;

            this.selectedAnswer = key;
        },

        // ---------------------------------------------------------------
        // Timer
        // ---------------------------------------------------------------
        startTimer() {
            this.timeLeft = this.timeLimit;
            this.resumeTimer();
        },

        // Restarts the interval without resetting `timeLeft` — used to resume
        // counting down after a transient/non-fatal error (e.g. a network
        // hiccup on submit, or skip's "already used" response) instead of
        // silently giving the player extra time via a full reset.
        resumeTimer() {
            this.stopTimer();

            this.timerInterval = setInterval(() => {
                if (this.interactionLocked) return;

                this.timeLeft--;

                if (this.timeLeft <= 0) {
                    this.timeLeft = 0;
                    this.timeUp();
                }
            }, 1000);
        },

        stopTimer() {
            if (this.timerInterval) {
                clearInterval(this.timerInterval);
                this.timerInterval = null;
            }
        },

        timeUp() {
            if (this.interactionLocked) return;

            this.showToast('หมดเวลา!', 'เวลาหมดแล้ว กำลังส่งคำตอบ...', 'warning');
            this.submitAnswer({ timeUp: true });
        },

        // ---------------------------------------------------------------
        // Keyboard shortcuts
        // ---------------------------------------------------------------
        handleKeydown(e) {
            if (this.interactionLocked) return;

            if (['KeyA', 'KeyB', 'KeyC', 'KeyD'].includes(e.code)) {
                const index = ['KeyA', 'KeyB', 'KeyC', 'KeyD'].indexOf(e.code);
                const opt = this.visibleOptions[index];
                if (opt) this.selectAnswer(opt.key);
                return;
            }

            if (e.code === 'Enter' && this.selectedAnswer) {
                this.submitAnswer();
                return;
            }

            if (e.code === 'Escape') {
                document.getElementById('quit-confirm-modal')?.showModal();
            }
        },

        // ---------------------------------------------------------------
        // Helpers (50:50 / ask audience / extra time)
        // `skip` is handled separately below (skipQuestion()) since — as of
        // the post-T1.1 fix — it advances the session's question pointer
        // server-side and returns a submit-answer-shaped payload instead of
        // the generic `{hidden_options|percentages|extra_seconds}` shape the
        // other three helpers use.
        // ---------------------------------------------------------------
        async useHelper(type) {
            if (this.helpersUsed[type] || this.interactionLocked) return;

            if (type === 'skip') {
                await this.skipQuestion();
                return;
            }

            try {
                const response = await fetch('/game/use-helper', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        session_id: this.sessionId,
                        helper_type: type,
                        question_id: this.question.id,
                    }),
                });

                const data = await this.safeJson(response);

                if (response.ok && data && data.success) {
                    this.helpersUsed[type] = true;
                    this.applyHelper(type, data.data);
                    this.showToast('ใช้ตัวช่วยสำเร็จ!', data.message, 'success');
                } else {
                    this.showToast('เกิดข้อผิดพลาด', (data && data.message) || 'ไม่สามารถใช้ตัวช่วยได้', 'error');
                }
            } catch (err) {
                this.showToast('เกิดข้อผิดพลาด', 'ไม่สามารถใช้ตัวช่วยได้', 'error');
            }
        },

        applyHelper(type, data) {
            switch (type) {
                case 'fifty_fifty':
                    this.hiddenOptions = data.hidden_options || [];
                    if (this.hiddenOptions.includes(this.selectedAnswer)) {
                        this.selectedAnswer = null;
                    }
                    break;

                case 'ask_audience':
                    this.audiencePercentages = data.percentages || {};
                    document.getElementById('audience-modal')?.showModal();
                    break;

                case 'extra_time':
                    this.timeLeft += data.extra_seconds || 0;
                    this.showToast('เพิ่มเวลาสำเร็จ!', `เพิ่มเวลา ${data.extra_seconds || 0} วินาที`, 'success');
                    break;
            }
        },

        // ---------------------------------------------------------------
        // Skip helper
        //
        // POST /game/use-helper with helper_type: "skip" now runs through
        // GameService::skipQuestion() server-side, which advances
        // current_question_index using the same lock/replay-guard/optimistic
        // compare-and-swap pattern as submit-answer, and returns a payload
        // shaped like submit-answer's top level (minus `correct`/
        // `points_earned`, since a skip is never "correct"): `data.data` has
        // `correct_answer`, `score`, `question_number`, `total_questions`,
        // `finished`, `next_question`, `redirect_url`.
        //
        // Quirk called out in the contract: a skip attempt against a missing
        // session, or one where the skip helper was already used, responds
        // with `success:false` on HTTP 200 (not 404/422 like every other
        // failure), so status alone cannot be trusted — always check
        // `data.success` first. On any failure the server leaves
        // `helper_skip` at `false`, so the player is free to retry.
        // ---------------------------------------------------------------
        async skipQuestion() {
            if (this.helpersUsed.skip || this.interactionLocked) return;

            this.skipping = true;
            this.stopTimer();

            try {
                const response = await fetch('/game/use-helper', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        session_id: this.sessionId,
                        helper_type: 'skip',
                        question_id: this.question.id,
                    }),
                });

                const data = await this.safeJson(response);

                if (data && data.success) {
                    this.handleSkipSuccess(data.data || {});
                } else {
                    this.handleSkipError(response.status, data);
                }
            } catch (err) {
                this.skipping = false;
                this.showToast('เกิดข้อผิดพลาด', 'ไม่สามารถข้ามคำถามได้ กรุณาลองใหม่', 'error');
                if (!this.locked) this.resumeTimer();
            }
        },

        handleSkipSuccess(data) {
            this.skipping = false;
            this.helpersUsed.skip = true;
            this.score = data.score;

            this.showToast('ข้ามคำถาม', 'ข้ามคำถามนี้เรียบร้อย กำลังไปคำถามถัดไป...', 'warning');

            if (data.finished) {
                this.locked = true;
                this.stopTimer();
                window.location.href = data.redirect_url || `/game/results/${this.sessionId}`;
                return;
            }

            // Unlike a real submit, skip has no correct/wrong feedback to reveal,
            // so go straight to the next question instead of opening the result
            // modal.
            this.loadNextQuestion(data.next_question);
        },

        handleSkipError(status, data) {
            this.skipping = false;
            this.handleGameStateError(status, data);
        },

        // ---------------------------------------------------------------
        // Submit answer
        // ---------------------------------------------------------------
        async submitAnswer(options = {}) {
            const { timeUp = false } = options;

            if (this.interactionLocked) return;
            if (!timeUp && !this.selectedAnswer) return;

            this.submitting = true;
            this.stopTimer();

            const payload = {
                session_id: this.sessionId,
                question_id: this.question.id,
                selected_answer: this.selectedAnswer || null,
                time_left: this.timeLeft,
                time_up: timeUp,
            };

            try {
                const response = await fetch('/game/submit-answer', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await this.safeJson(response);

                if (response.ok && data && data.success) {
                    this.handleSubmitSuccess(data);
                } else {
                    this.handleSubmitError(response.status, data);
                }
            } catch (err) {
                this.submitting = false;
                this.showToast('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่', 'error');
                if (!this.locked) this.resumeTimer();
            }
        },

        async safeJson(response) {
            try {
                return await response.json();
            } catch (err) {
                return null;
            }
        },

        handleSubmitSuccess(data) {
            this.submitting = false;
            this.revealed = true;

            this.score = data.score;
            this.correctAnswer = data.correct_answer;
            this.lastCorrect = data.correct;
            this.lastPointsEarned = data.points_earned;

            this.pendingNextQuestion = data.next_question;
            this.pendingFinished = data.finished;
            this.pendingRedirectUrl = data.redirect_url;

            this.showToast(data.correct ? 'ถูกต้อง!' : 'ผิด!', data.message, data.correct ? 'success' : 'error');

            setTimeout(() => {
                document.getElementById('result-modal')?.showModal();
            }, 500);
        },

        // Called from the result modal's "next question" / "ดูผลลัพธ์" button.
        // The next question payload was already delivered in the submit-answer
        // response, so this never issues another network request.
        proceedNext() {
            document.getElementById('result-modal')?.close();

            if (this.pendingFinished) {
                this.locked = true;
                this.stopTimer();
                window.location.href = this.pendingRedirectUrl || `/game/results/${this.sessionId}`;
                return;
            }

            this.loadNextQuestion(this.pendingNextQuestion);
        },

        loadNextQuestion(nextQuestion) {
            this.question = {
                id: nextQuestion.id,
                question_text: nextQuestion.question_text,
                option_a: nextQuestion.option_a,
                option_b: nextQuestion.option_b,
                option_c: nextQuestion.option_c,
                option_d: nextQuestion.option_d,
                image_path: nextQuestion.image_path,
                difficulty: nextQuestion.difficulty,
                subject_name: nextQuestion.subject_name,
            };
            this.currentQuestionNumber = nextQuestion.question_number;
            this.timeLimit = nextQuestion.time_limit;

            this.selectedAnswer = null;
            this.hiddenOptions = [];
            this.audiencePercentages = null;
            this.correctAnswer = null;
            this.lastCorrect = null;
            this.lastPointsEarned = 0;
            this.revealed = false;
            this.submitting = false;
            this.pendingNextQuestion = null;
            this.pendingFinished = false;
            this.pendingRedirectUrl = null;

            this.startTimer();
        },

        // ---------------------------------------------------------------
        // Error handling — keep in sync with T1.1 JSON contract (and its
        // post-T1.1 skip-helper follow-up). Shared between submit-answer and
        // skip, which use the identical Thai message catalogue.
        // ---------------------------------------------------------------
        handleSubmitError(status, data) {
            this.submitting = false;
            this.handleGameStateError(status, data);
        },

        handleGameStateError(status, data) {
            const message = (data && data.message) || 'เกิดข้อผิดพลาด กรุณาลองใหม่';
            // Machine-readable code from the server; Thai-message fallbacks below
            // cover older responses that predate error_code.
            const code = (data && data.error_code) || null;

            // 419: CSRF token / session expired entirely.
            if (status === 419) {
                this.terminate('เซสชันหมดอายุ', message || 'เซสชันหมดอายุ กรุณาเริ่มเกมใหม่อีกครั้ง', '/game');
                return;
            }

            // Session/game data not found on the server — cannot resume.
            // Skip-only quirk (see GameController::useHelper's skip branch): the
            // pre-check for a missing session responds with the default 200
            // status instead of 404, so the error code/message must also be
            // matched regardless of status, not just via `status === 404`.
            if (status === 404 || code === 'session_not_found' || code === 'session_data_missing'
                || message === 'ไม่พบเซสชันเกม') {
                this.terminate('ไม่พบเซสชันเกม', message, '/game');
                return;
            }

            if (status === 422) {
                // Game already finished server-side — go straight to results.
                if (code === 'game_completed' || message === 'เกมนี้จบไปแล้ว') {
                    this.terminate('เกมจบแล้ว', message, `/game/results/${this.sessionId}`);
                    return;
                }

                // Laravel's standard validation-error shape (`{message, errors}`) is
                // an English framework default, not one of the custom Thai game-state
                // messages below — it should not normally happen from this client,
                // but show a friendlier Thai message instead of surfacing it raw.
                const friendlyMessage = data && data.errors ? 'ข้อมูลที่ส่งไม่ถูกต้อง กำลังโหลดคำถามใหม่...' : message;

                // Any other 422 (out-of-order submit, double-submit/replay guard,
                // an internal consistency error, or a validation error) means our
                // local idea of "the current question" has drifted from the server.
                // Re-fetch the question page — it always renders whatever the server
                // considers current — instead of leaving the UI stuck.
                this.terminate('ข้อมูลไม่ตรงกัน', friendlyMessage, `/game/question/${this.sessionId}`);
                return;
            }

            // Anything else — e.g. skip's non-fatal "ใช้ตัวช่วยนี้แล้ว" (HTTP 200,
            // helper already used — the player can keep playing without it), a
            // network hiccup, or an unexpected 5xx — let the player retry/keep
            // playing instead of ending the game.
            this.showToast('เกิดข้อผิดพลาด', message, 'error');
            if (!this.locked) this.resumeTimer();
        },

        terminate(title, message, redirectUrl) {
            this.locked = true;
            this.stopTimer();
            this.showToast(title, message, 'error');
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 1500);
        },

        // ---------------------------------------------------------------
        // Quit
        // ---------------------------------------------------------------
        quitGame() {
            this.locked = true;
            this.stopTimer();

            fetch('/game/quit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({ session_id: this.sessionId }),
            }).finally(() => {
                window.location.href = '/game';
            });
        },

        // ---------------------------------------------------------------
        // Toast notifications
        // ---------------------------------------------------------------
        showToast(title, description, type = 'info') {
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 left-1/2 transform -translate-x-1/2 z-50 animate-slide-up';

            const styles = {
                success: { bg: 'bg-gradient-to-r from-emerald-500 to-green-600', icon: 'fa-check-circle' },
                error: { bg: 'bg-gradient-to-r from-red-500 to-rose-600', icon: 'fa-times-circle' },
                warning: { bg: 'bg-gradient-to-r from-amber-500 to-orange-600', icon: 'fa-exclamation-circle' },
                info: { bg: 'bg-gradient-to-r from-blue-500 to-indigo-600', icon: 'fa-info-circle' },
            }[type] || { bg: 'bg-gradient-to-r from-blue-500 to-indigo-600', icon: 'fa-info-circle' };

            toast.innerHTML = `
                <div class="${styles.bg} text-white px-6 py-4 rounded-2xl shadow-2xl flex items-center gap-4 min-w-[280px]">
                    <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                        <i class="fas ${styles.icon} text-2xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-lg">${title}</h3>
                        <div class="text-sm text-white/90">${description}</div>
                    </div>
                </div>
            `;

            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
                setTimeout(() => toast.remove(), 300);
            }, 2700);
        },
    };
}

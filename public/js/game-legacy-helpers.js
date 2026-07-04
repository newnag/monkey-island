// Legacy `window.gameHelpers` — extracted verbatim (T4.7) from the inline
// <script> that used to sit at the bottom of resources/views/game/layout.blade.php.
//
// NOTE: this is dead code. It predates the Alpine.js rewrite of the question
// page (see resources/views/game/question.blade.php + public/js/game-question.js),
// which implements 50:50 / ask-audience / extra-time / skip by calling the
// server (`/game/use-helper`) instead of faking the result client-side. Nothing
// currently references `window.gameHelpers`. It was moved here as-is (not
// deleted) to avoid any behavior change while relocating inline script out of
// the Blade layout.
window.gameHelpers = {
    fiftyFifty: function() {
        const correctAnswer = window.currentQuestion?.correct_answer;
        const options = ['a', 'b', 'c', 'd'];
        const wrongOptions = options.filter(opt => opt !== correctAnswer);
        const toHide = wrongOptions.sort(() => Math.random() - 0.5).slice(0, 2);

        toHide.forEach(option => {
            const button = document.querySelector(`[data-answer="${option}"]`);
            if (button) {
                button.style.opacity = '0.3';
                button.disabled = true;
            }
        });

        document.getElementById('helper-fifty-fifty').disabled = true;
        this.markHelperUsed('fifty_fifty');
    },

    askAudience: function() {
        const correctAnswer = window.currentQuestion?.correct_answer;
        const options = ['a', 'b', 'c', 'd'];
        const correctPercent = Math.floor(Math.random() * 30) + 40;
        const remaining = 100 - correctPercent;
        const wrongPercents = [];

        options.forEach(opt => {
            if (opt === correctAnswer) {
                wrongPercents.push(correctPercent);
            } else {
                wrongPercents.push(Math.floor(Math.random() * (remaining / 3)));
            }
        });

        let pollHtml = '<div class="bg-white p-4 rounded-lg mb-4"><h3 class="font-bold mb-2 text-gray-800">👥 ผลโหวตจากผู้ชม</h3>';
        options.forEach((opt, index) => {
            pollHtml += `<div class="flex items-center mb-1">
                <span class="w-8 text-gray-700">${opt.toUpperCase()}:</span>
                <div class="flex-1 bg-gray-200 rounded-full h-4 ml-2">
                    <div class="bg-indigo-500 h-4 rounded-full transition-all duration-500" style="width: ${wrongPercents[index]}%"></div>
                </div>
                <span class="ml-2 w-12 text-right text-gray-700">${wrongPercents[index]}%</span>
            </div>`;
        });
        pollHtml += '</div>';

        document.getElementById('audience-poll').innerHTML = pollHtml;
        document.getElementById('helper-ask-audience').disabled = true;
        this.markHelperUsed('ask_audience');
    },

    extraTime: function() {
        if (window.gameTimer) {
            window.timeLeft += 30;
            document.getElementById('time-display').textContent = window.timeLeft;
        }
        document.getElementById('helper-extra-time').disabled = true;
        this.markHelperUsed('extra_time');
    },

    skipQuestion: function() {
        if (confirm('คุณแน่ใจหรือไม่ที่จะข้ามข้อนี้? (จะไม่ได้คะแนนสำหรับข้อนี้)')) {
            document.getElementById('helper-skip').disabled = true;
            this.markHelperUsed('skip');
            this.nextQuestion();
        }
    },

    markHelperUsed: function(helper) {
        if (!window.helpersUsed) window.helpersUsed = [];
        window.helpersUsed.push(helper);
    },

    nextQuestion: function() {
        if (window.nextQuestionCallback) window.nextQuestionCallback();
    }
};

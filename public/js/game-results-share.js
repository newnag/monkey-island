// Results page — share buttons + confetti celebration for good scores.
// Extracted (T4.7) from the inline <script> in resources/views/game/results.blade.php.
//
// Reads server-rendered score data from `window.gameResultsShareData`, set by
// a small inline <script> block left in the view (see the T4.7 note there)
// since that data can't be baked into a static asset file.

function shareToFacebook() {
    const { totalScore, correctAnswers, totalQuestions } = window.gameResultsShareData;
    const url = encodeURIComponent(window.location.origin);
    const text = encodeURIComponent(`ฉันเพิ่งได้คะแนน ${totalScore} คะแนนใน Monkey Island Quiz! ตอบถูก ${correctAnswers} จาก ${totalQuestions} ข้อ`);
    window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${text}`, '_blank');
}

function shareToTwitter() {
    const { totalScore, correctAnswers, totalQuestions } = window.gameResultsShareData;
    const url = encodeURIComponent(window.location.origin);
    const text = encodeURIComponent(`ฉันเพิ่งได้คะแนน ${totalScore} คะแนนใน Monkey Island Quiz! ตอบถูก ${correctAnswers} จาก ${totalQuestions} ข้อ #MonkeyIslandQuiz`);
    window.open(`https://twitter.com/intent/tweet?url=${url}&text=${text}`, '_blank');
}

function shareToLine() {
    const { totalScore, correctAnswers, totalQuestions } = window.gameResultsShareData;
    const url = encodeURIComponent(window.location.origin);
    const text = encodeURIComponent(`ฉันเพิ่งได้คะแนน ${totalScore} คะแนนใน Monkey Island Quiz! ตอบถูก ${correctAnswers} จาก ${totalQuestions} ข้อ`);
    window.open(`https://social-plugins.line.me/lineit/share?url=${url}&text=${text}`, '_blank');
}

function copyResult() {
    const { totalScore, correctAnswers, totalQuestions } = window.gameResultsShareData;
    const text = `ฉันเพิ่งได้คะแนน ${totalScore} คะแนนใน Monkey Island Quiz! ตอบถูก ${correctAnswers} จาก ${totalQuestions} ข้อ - ${window.location.origin}`;

    navigator.clipboard.writeText(text).then(() => {
        const btn = document.getElementById('copy-btn');
        btn.innerHTML = '<i class="fas fa-check"></i>';
        btn.classList.add('bg-green-500/40');
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-copy"></i>';
            btn.classList.remove('bg-green-500/40');
        }, 2000);
    }).catch(() => {
        alert('ไม่สามารถคัดลอกได้');
    });
}

function createConfetti() {
    const confetti = document.createElement('div');
    const colors = ['#6366f1', '#f59e0b', '#10b981', '#ef4444', '#ec4899', '#8b5cf6'];
    confetti.style.cssText = `
        position: fixed;
        top: -10px;
        left: ${Math.random() * 100}vw;
        width: ${6 + Math.random() * 6}px;
        height: ${6 + Math.random() * 6}px;
        background: ${colors[Math.floor(Math.random() * colors.length)]};
        border-radius: ${Math.random() > 0.5 ? '50%' : '2px'};
        pointer-events: none;
        z-index: 1000;
        animation: confettiFall ${2 + Math.random() * 2}s linear forwards;
    `;
    document.body.appendChild(confetti);
    setTimeout(() => confetti.remove(), 4000);
}

// Confetti for good scores
document.addEventListener('DOMContentLoaded', () => {
    if (window.gameResultsShareData.accuracy >= 80) {
        for (let i = 0; i < 40; i++) {
            setTimeout(() => createConfetti(), i * 50);
        }
    }
});

if (!document.getElementById('confetti-style')) {
    const style = document.createElement('style');
    style.id = 'confetti-style';
    style.textContent = `
        @keyframes confettiFall {
            to { transform: translateY(100vh) rotate(${360 + Math.random() * 360}deg); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
}

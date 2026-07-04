// Result page (non-ranking single-session summary) — share button.
// Extracted (T4.7) from the inline <script> in resources/views/game/result.blade.php.
//
// Reads the score from `window.gameResultShareData`, set by a small inline
// <script> block left in the view since that data can't be baked into a
// static asset file.

function shareResult() {
    const { score } = window.gameResultShareData;
    const text = `ฉันทำคะแนนได้ ${score} คะแนนจากการเล่นเกม Monkey Island!`;

    if (navigator.share) {
        navigator.share({
            title: 'ผลคะแนนเกม Monkey Island',
            text,
            url: window.location.origin
        });
    } else {
        navigator.clipboard.writeText(`${text} ${window.location.origin}`).then(() => {
            alert('คัดลอกผลคะแนนแล้ว!');
        });
    }
}

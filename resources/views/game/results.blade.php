@extends('game.layout')

@section('title', 'ผลการเล่น')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-8">
    <div class="w-full max-w-4xl">

        <!-- Result Header -->
        <div class="text-center mb-8 fade-in-up">
            <div class="w-24 h-24 mx-auto mb-4 bg-white/20 backdrop-blur rounded-full flex items-center justify-center">
                @if($accuracy >= 80)
                    <span class="text-5xl">🏆</span>
                @elseif($accuracy >= 50)
                    <span class="text-5xl">⭐</span>
                @else
                    <span class="text-5xl">💪</span>
                @endif
            </div>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-white mb-2 heading-font drop-shadow-lg">เกมจบแล้ว!</h1>
            <p class="text-white/70 text-lg">ผลการเล่น {{ ucfirst($session->mode) }} Mode</p>
        </div>

        <!-- Score Card -->
        <div class="card-game rounded-2xl p-6 sm:p-8 mb-6 fade-in-up">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                <!-- Total Score -->
                <div class="bg-gradient-to-br from-amber-400 to-orange-500 text-white p-5 rounded-2xl shadow-lg">
                    <i class="fas fa-star text-3xl mb-2 drop-shadow"></i>
                    <h3 class="text-sm font-semibold opacity-90 mb-1">คะแนนรวม</h3>
                    <p class="text-3xl font-extrabold heading-font">{{ number_format($session->total_score) }}</p>
                </div>

                <!-- Correct Answers -->
                <div class="bg-gradient-to-br from-emerald-400 to-green-500 text-white p-5 rounded-2xl shadow-lg">
                    <i class="fas fa-check-circle text-3xl mb-2 drop-shadow"></i>
                    <h3 class="text-sm font-semibold opacity-90 mb-1">ตอบถูก</h3>
                    <p class="text-3xl font-extrabold heading-font">{{ $correctAnswers }}<span class="text-lg opacity-80">/{{ $totalQuestions }}</span></p>
                </div>

                <!-- Accuracy -->
                <div class="bg-gradient-to-br from-blue-400 to-indigo-500 text-white p-5 rounded-2xl shadow-lg">
                    <i class="fas fa-bullseye text-3xl mb-2 drop-shadow"></i>
                    <h3 class="text-sm font-semibold opacity-90 mb-1">ความแม่นยำ</h3>
                    <p class="text-3xl font-extrabold heading-font">{{ $accuracy }}%</p>
                </div>
            </div>
        </div>

        <!-- Game Statistics -->
        <div class="card-game rounded-2xl p-6 sm:p-8 mb-6 fade-in-up">
            <h2 class="text-xl font-bold text-gray-800 mb-5 text-center heading-font">
                <i class="fas fa-chart-bar text-indigo-500 mr-2"></i>สถิติการเล่น
            </h2>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="text-center p-4 bg-gray-50 rounded-xl">
                    <i class="fas fa-clock text-gray-400 text-xl mb-2"></i>
                    <h4 class="font-semibold text-gray-800 text-sm">เวลาที่ใช้</h4>
                    <p class="text-lg font-bold text-indigo-600 heading-font">{{ gmdate('i:s', $session->time_used) }}</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded-xl">
                    <i class="fas fa-hands-helping text-gray-400 text-xl mb-2"></i>
                    <h4 class="font-semibold text-gray-800 text-sm">ตัวช่วยที่ใช้</h4>
                    <p class="text-lg font-bold text-indigo-600 heading-font">{{ $helpersUsedCount }} / 4</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded-xl">
                    <i class="fas fa-stopwatch text-gray-400 text-xl mb-2"></i>
                    <h4 class="font-semibold text-gray-800 text-sm">เฉลี่ย/ข้อ</h4>
                    <p class="text-lg font-bold text-indigo-600 heading-font">{{ $averageTimePerQuestion }}s</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded-xl">
                    <i class="fas fa-book text-gray-400 text-xl mb-2"></i>
                    <h4 class="font-semibold text-gray-800 text-sm">วิชา</h4>
                    <p class="text-lg font-bold text-indigo-600 heading-font truncate">{{ $session->subject->name ?? 'หลายวิชา' }}</p>
                </div>
            </div>
        </div>

        @if($session->mode === 'ranking' && $leaderboardPosition)
        <!-- Leaderboard Position -->
        <div class="bg-gradient-to-r from-purple-500 to-pink-500 rounded-2xl shadow-xl p-6 sm:p-8 mb-6 text-center text-white fade-in-up">
            <i class="fas fa-medal text-4xl mb-3 drop-shadow"></i>
            <h2 class="text-2xl font-bold mb-2 heading-font">อันดับของคุณ</h2>
            <p class="text-5xl font-extrabold mb-2 heading-font">#{{ $leaderboardPosition }}</p>
            <p class="text-white/80">จากทั้งหมด {{ $totalPlayers }} คน</p>
            
            @if($leaderboardPosition <= 10)
            <div class="mt-4 p-3 bg-white/20 rounded-xl backdrop-blur">
                <p class="font-semibold">🎉 ยินดีด้วย! คุณอยู่ใน Top 10</p>
            </div>
            @endif
        </div>
        @endif

        <!-- Question Review -->
        <div class="card-game rounded-2xl p-6 sm:p-8 mb-6 fade-in-up">
            <h2 class="text-xl font-bold text-gray-800 mb-5 text-center heading-font">
                <i class="fas fa-list-check text-indigo-500 mr-2"></i>รายละเอียดคำตอบ
            </h2>

            <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                @foreach($questionAnswers as $index => $qa)
                <div class="flex items-center justify-between p-3 sm:p-4 rounded-xl border-2 transition
                           {{ $qa['correct'] ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' }}">
                    <div class="flex-1 min-w-0 mr-3">
                        <h4 class="font-bold text-gray-800 text-sm">
                            ข้อ {{ $index + 1 }}: {{ Str::limit($qa['question'], 50) }}
                        </h4>
                        <p class="text-xs text-gray-500 mt-0.5">
                            คำตอบของคุณ: <span class="font-semibold">{{ $qa['selected_answer'] ? $qa['selected_option'] : 'ไม่ตอบ' }}</span>
                            @if(!$qa['correct'])
                                <span class="text-green-600 ml-1">| ถูกต้อง: {{ $qa['correct_option'] }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <div class="flex items-center gap-1">
                            @if($qa['correct'])
                                <i class="fas fa-check-circle text-green-500 text-lg"></i>
                                <span class="font-bold text-green-600">+{{ $qa['points'] }}</span>
                            @else
                                <i class="fas fa-times-circle text-red-500 text-lg"></i>
                                <span class="font-bold text-red-500">0</span>
                            @endif
                        </div>
                        <div class="text-[10px] text-gray-400 mt-0.5">{{ $qa['time_used'] }}s</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="text-center space-y-5 fade-in-up">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('game.play', $session->mode) }}" class="btn-game btn-primary-game btn-lg">
                    <i class="fas fa-redo"></i> เล่นอีกครั้ง
                </a>
                <a href="{{ route('game.index') }}" class="btn-game btn-outline-game btn-lg">
                    <i class="fas fa-gamepad"></i> เลือกโหมดอื่น
                </a>
                @if($session->mode === 'ranking')
                <a href="{{ route('game.leaderboard') }}" class="btn-game btn-secondary-game btn-lg">
                    <i class="fas fa-trophy"></i> ดูอันดับ
                </a>
                @endif
            </div>

            <!-- Share Results -->
            <div class="pt-2">
                <p class="text-white/60 mb-3 text-sm">แชร์ผลคะแนนของคุณ</p>
                <div class="flex justify-center gap-3">
                    <button class="w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition" onclick="shareToFacebook()">
                        <i class="fab fa-facebook-f"></i>
                    </button>
                    <button class="w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition" onclick="shareToTwitter()">
                        <i class="fab fa-twitter"></i>
                    </button>
                    <button class="w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition" onclick="shareToLine()">
                        <i class="fab fa-line"></i>
                    </button>
                    <button class="w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition" onclick="copyResult()" id="copy-btn">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function shareToFacebook() {
    const url = encodeURIComponent(window.location.origin);
    const text = encodeURIComponent(`ฉันเพิ่งได้คะแนน {{ $session->total_score }} คะแนนใน Monkey Island Quiz! ตอบถูก {{ $correctAnswers }} จาก {{ $totalQuestions }} ข้อ`);
    window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${text}`, '_blank');
}

function shareToTwitter() {
    const url = encodeURIComponent(window.location.origin);
    const text = encodeURIComponent(`ฉันเพิ่งได้คะแนน {{ $session->total_score }} คะแนนใน Monkey Island Quiz! ตอบถูก {{ $correctAnswers }} จาก {{ $totalQuestions }} ข้อ #MonkeyIslandQuiz`);
    window.open(`https://twitter.com/intent/tweet?url=${url}&text=${text}`, '_blank');
}

function shareToLine() {
    const url = encodeURIComponent(window.location.origin);
    const text = encodeURIComponent(`ฉันเพิ่งได้คะแนน {{ $session->total_score }} คะแนนใน Monkey Island Quiz! ตอบถูก {{ $correctAnswers }} จาก {{ $totalQuestions }} ข้อ`);
    window.open(`https://social-plugins.line.me/lineit/share?url=${url}&text=${text}`, '_blank');
}

function copyResult() {
    const text = `ฉันเพิ่งได้คะแนน {{ $session->total_score }} คะแนนใน Monkey Island Quiz! ตอบถูก {{ $correctAnswers }} จาก {{ $totalQuestions }} ข้อ - ${window.location.origin}`;
    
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

// Confetti for good scores
document.addEventListener('DOMContentLoaded', () => {
    @if($accuracy >= 80)
    for (let i = 0; i < 40; i++) {
        setTimeout(() => createConfetti(), i * 50);
    }
    @endif
});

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
</script>
@endpush

@endsection

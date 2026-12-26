@extends('game.layout')

@section('title', 'ผลการเล่น')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6 sm:py-8">
    <!-- Result Header -->
    <div class="text-center mb-6 fade-in-up">
        <div class="w-20 h-20 mx-auto mb-3 bg-white border border-slate-200 shadow-sm rounded-3xl flex items-center justify-center text-4xl">
            @if($accuracy >= 80) 🏆 @elseif($accuracy >= 50) ⭐ @else 💪 @endif
        </div>
        <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 heading-font">เกมจบแล้ว!</h1>
        <p class="text-slate-500 text-sm sm:text-base mt-1">สรุปผลการเล่น {{ ucfirst($session->mode) }} Mode</p>
    </div>

    <!-- Score Summary -->
    <div class="grid grid-cols-3 gap-3 sm:gap-4 mb-6 fade-in-up">
        <div class="card-game rounded-2xl p-4 sm:p-5 text-center border-t-4 border-t-amber-500">
            <div class="text-xs font-semibold text-slate-500">คะแนนรวม</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-amber-600 heading-font mt-1">{{ number_format($session->total_score) }}</div>
        </div>
        <div class="card-game rounded-2xl p-4 sm:p-5 text-center border-t-4 border-t-emerald-500">
            <div class="text-xs font-semibold text-slate-500">ตอบถูก</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-emerald-600 heading-font mt-1">{{ $correctAnswers }}<span class="text-sm text-slate-400">/{{ $totalQuestions }}</span></div>
        </div>
        <div class="card-game rounded-2xl p-4 sm:p-5 text-center border-t-4 border-t-blue-600">
            <div class="text-xs font-semibold text-slate-500">ความแม่นยำ</div>
            <div class="text-2xl sm:text-3xl font-extrabold text-blue-600 heading-font mt-1">{{ $accuracy }}%</div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="card-game rounded-2xl p-5 sm:p-6 mb-6 fade-in-up">
        <h2 class="text-base font-bold text-slate-900 mb-4 heading-font">สถิติการเล่น</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="p-3.5 bg-slate-50 rounded-xl text-center">
                <div class="text-xs text-slate-500">เวลาที่ใช้</div>
                <div class="text-lg font-bold text-slate-900 heading-font mt-0.5">{{ gmdate('i:s', $session->time_used) }}</div>
            </div>
            <div class="p-3.5 bg-slate-50 rounded-xl text-center">
                <div class="text-xs text-slate-500">ตัวช่วยที่ใช้</div>
                <div class="text-lg font-bold text-slate-900 heading-font mt-0.5">{{ $helpersUsedCount }} / 4</div>
            </div>
            <div class="p-3.5 bg-slate-50 rounded-xl text-center">
                <div class="text-xs text-slate-500">เฉลี่ย/ข้อ</div>
                <div class="text-lg font-bold text-slate-900 heading-font mt-0.5">{{ $averageTimePerQuestion }}s</div>
            </div>
            <div class="p-3.5 bg-slate-50 rounded-xl text-center">
                <div class="text-xs text-slate-500">วิชา</div>
                <div class="text-base font-bold text-slate-900 heading-font mt-0.5 truncate">{{ $session->subject->name ?? 'หลายวิชา' }}</div>
            </div>
        </div>
    </div>

    @if($session->mode === 'ranking' && $leaderboardPosition)
    <div class="rounded-2xl p-6 mb-6 text-center text-white bg-gradient-to-r from-[#6D28D9] to-[#F59E0B] shadow-md fade-in-up">
        <div class="text-xs font-bold uppercase tracking-wider opacity-90">อันดับของคุณ</div>
        <div class="text-4xl sm:text-5xl font-extrabold heading-font my-1">#{{ $leaderboardPosition }}</div>
        <div class="text-sm opacity-90">จากทั้งหมด {{ $totalPlayers }} คน</div>
    </div>
    @endif

    <!-- Question Review -->
    <div class="card-game rounded-2xl p-5 sm:p-6 mb-6 fade-in-up">
        <h2 class="text-base font-bold text-slate-900 mb-4 heading-font">รายละเอียดคำตอบ</h2>
        <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
            @foreach($questionAnswers as $index => $qa)
            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border {{ $qa['correct'] ? 'bg-emerald-50/70 border-emerald-200' : 'bg-red-50/70 border-red-200' }}">
                <div class="min-w-0">
                    <h4 class="font-bold text-slate-900 text-sm">ข้อ {{ $index + 1 }}: {{ Str::limit($qa['question'], 60) }}</h4>
                    <p class="text-xs text-slate-600 mt-0.5">
                        คำตอบของคุณ: <span class="font-semibold">{{ $qa['selected_answer'] ? $qa['selected_option'] : 'ไม่ตอบ' }}</span>
                        @if(!$qa['correct'])
                            <span class="text-emerald-700 font-semibold ml-1">| เฉลย: {{ $qa['correct_option'] }}</span>
                        @endif
                    </p>
                </div>
                <span class="shrink-0 text-sm font-bold {{ $qa['correct'] ? 'text-emerald-600' : 'text-red-600' }}">
                    {{ $qa['correct'] ? '✓ ถูก' : '✗ ผิด' }}
                </span>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Actions -->
    <div class="flex flex-wrap justify-center gap-3 fade-in-up">
        <a href="{{ route('game.play', $session->mode) }}" class="btn-game btn-primary-game">เล่นอีกครั้ง</a>
        <a href="{{ route('game.leaderboard') }}" class="btn-game btn-danger-game">ดูอันดับ</a>
        <a href="{{ route('home') }}" class="btn-game btn-ghost-game">กลับหน้าหลัก</a>
    </div>
</div>
@endsection

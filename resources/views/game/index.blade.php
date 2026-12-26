@extends('game.layout')

@section('title', 'หน้าหลัก')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 sm:py-8">
    <!-- Hero Welcome + Quick Stats -->
    <section class="card-game rounded-2xl p-5 sm:p-7 mb-6 sm:mb-8 fade-in-up">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold mb-2.5">
                    <span>🐵</span>
                    <span>Modern Playful Quiz</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 heading-font leading-tight">
                    สวัสดี, {{ $playerStats['nickname'] ?? 'ผู้เล่น' }}! พร้อมท้าทายความรู้หรือยัง?
                </h1>
                <p class="text-slate-500 text-sm sm:text-base mt-1">
                    เลือกโหมดที่ชอบแล้วเริ่มทำข้อสอบ สะสมการ์ดหายาก และไต่อันดับได้เลย
                </p>
            </div>

            <!-- Quick Stats Strip -->
            <div class="grid grid-cols-3 gap-2.5 sm:gap-3 shrink-0">
                <a href="{{ route('game.leaderboard') }}" class="bg-slate-50 hover:bg-violet-50 border border-slate-200/80 rounded-xl px-3 py-2.5 text-center transition">
                    <div class="text-[11px] font-semibold text-slate-500">อันดับ</div>
                    <div class="text-lg sm:text-xl font-extrabold text-violet-700 heading-font mt-0.5">
                        {{ $playerStats['rank'] ? '#'.$playerStats['rank'] : '—' }}
                    </div>
                </a>
                <a href="{{ route('cards.collection') }}" class="bg-slate-50 hover:bg-emerald-50 border border-slate-200/80 rounded-xl px-3 py-2.5 text-center transition">
                    <div class="text-[11px] font-semibold text-slate-500">การ์ดสะสม</div>
                    <div class="text-lg sm:text-xl font-extrabold text-emerald-600 heading-font mt-0.5">
                        {{ $playerStats['owned_cards'] ?? 0 }}/{{ $playerStats['total_cards'] ?? 0 }}
                    </div>
                </a>
                <div class="bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2.5 text-center">
                    <div class="text-[11px] font-semibold text-slate-500">Streak สูงสุด</div>
                    <div class="text-lg sm:text-xl font-extrabold text-orange-600 heading-font mt-0.5">
                        {{ $playerStats['best_streak'] ?? 0 }} 🔥
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4 Mode Tiles (2x2 on Mobile, 4 across on Desktop) -->
    <section class="mb-8 fade-in-up">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg sm:text-xl font-bold text-slate-900 heading-font">เลือกโหมดเกม</h2>
            <span class="text-xs text-slate-500">4 โหมดให้เลือกเล่น</span>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            <!-- Single Mode (#2563EB) -->
            <a href="{{ route('game.play', 'single') }}"
               class="group card-game rounded-2xl p-4 sm:p-5 flex flex-col justify-between border-t-4 border-t-[#2563EB] hover:-translate-y-0.5">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-11 h-11 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center text-2xl">🎯</span>
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-[#2563EB]">10 ข้อ</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 heading-font">Single Mode</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">ฝึกฝนเฉพาะวิชา · 30 วิ/ข้อ</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm font-bold text-[#2563EB]">
                    <span>เริ่มเล่น</span>
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </a>

            <!-- Mixed Mode (#EA580C) -->
            <a href="{{ route('game.play', 'mixed') }}"
               class="group card-game rounded-2xl p-4 sm:p-5 flex flex-col justify-between border-t-4 border-t-[#EA580C] hover:-translate-y-0.5">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-11 h-11 rounded-xl bg-orange-50 text-[#EA580C] flex items-center justify-center text-2xl">🔥</span>
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-orange-50 text-[#EA580C]">20 ข้อ</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 heading-font">Mixed Mode</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">ท้าทายต่อเนื่อง · 30 วิ/ข้อ</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm font-bold text-[#EA580C]">
                    <span>เริ่มเล่น</span>
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </a>

            <!-- Fun Mode (#10B981) -->
            <a href="{{ route('game.play', 'fun') }}"
               class="group card-game rounded-2xl p-4 sm:p-5 flex flex-col justify-between border-t-4 border-t-[#10B981] hover:-translate-y-0.5">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-11 h-11 rounded-xl bg-emerald-50 text-[#10B981] flex items-center justify-center text-2xl">🎉</span>
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#10B981]">15 ข้อ</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 heading-font">Fun Mode</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">เล่นชิล ๆ ไม่กดดัน · 45 วิ/ข้อ</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm font-bold text-[#10B981]">
                    <span>เริ่มเล่น</span>
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </a>

            <!-- Ranking Mode PRO (#6D28D9 / #F59E0B) -->
            <a href="{{ route('game.play', 'ranking') }}"
               class="group card-game rounded-2xl p-4 sm:p-5 flex flex-col justify-between border-t-4 border-t-[#6D28D9] hover:-translate-y-0.5 relative overflow-hidden">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="w-11 h-11 rounded-xl bg-violet-50 text-[#6D28D9] flex items-center justify-center text-2xl">🏆</span>
                        <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full bg-gradient-to-r from-[#6D28D9] to-[#F59E0B] text-white">PRO · 25 ข้อ</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 heading-font">Ranking Mode</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">แข่งชิงอันดับ · 20 วิ/ข้อ</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs sm:text-sm font-bold text-[#6D28D9]">
                    <span>เข้าสู่สนามแข่ง</span>
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </div>
            </a>
        </div>
    </section>

    <!-- Gacha & Collection Strip -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-8 fade-in-up">
        <a href="{{ route('gacha.index') }}" class="card-game rounded-2xl p-4 sm:p-5 flex items-center gap-4 hover:border-orange-300">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 text-white flex items-center justify-center text-2xl shrink-0 shadow-sm">🎰</div>
            <div class="min-w-0">
                <h3 class="font-bold text-slate-900 heading-font">กาชาปอง</h3>
                <p class="text-xs text-slate-500">สุ่มการ์ดเทพเจ้า x1 / x10</p>
            </div>
        </a>
        <a href="{{ route('cards.index') }}" class="card-game rounded-2xl p-4 sm:p-5 flex items-center gap-4 hover:border-blue-300">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center text-2xl shrink-0 shadow-sm">📚</div>
            <div class="min-w-0">
                <h3 class="font-bold text-slate-900 heading-font">สมุดการ์ด</h3>
                <p class="text-xs text-slate-500">ดูการ์ดทั้งหมดในระบบ</p>
            </div>
        </a>
        <a href="{{ route('cards.collection') }}" class="card-game rounded-2xl p-4 sm:p-5 flex items-center gap-4 hover:border-emerald-300">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-2xl shrink-0 shadow-sm">🗂️</div>
            <div class="min-w-0">
                <h3 class="font-bold text-slate-900 heading-font">คอลเลกชันของฉัน</h3>
                <p class="text-xs text-slate-500">สะสมแล้ว {{ $playerStats['owned_cards'] ?? 0 }}/{{ $playerStats['total_cards'] ?? 0 }} ใบ</p>
            </div>
        </a>
    </section>

    <!-- Available Subjects -->
    <section class="card-game rounded-2xl p-5 sm:p-6 fade-in-up">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base sm:text-lg font-bold text-slate-900 heading-font flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span>วิชาที่เปิดให้เล่น</span>
            </h2>
            <span class="text-xs font-semibold text-slate-500">{{ $subjects->count() }} วิชา</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($subjects as $subject)
                <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-200/70">
                    <div class="w-10 h-10 bg-blue-100/80 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <h4 class="font-bold text-slate-900 text-sm truncate">{{ $subject->name }}</h4>
                        <p class="text-slate-500 text-xs">{{ $subject->questions_count }} ข้อสอบ</p>
                        @if($subject->description)
                            <p class="text-slate-400 text-xs truncate">{{ Str::limit($subject->description, 45) }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection

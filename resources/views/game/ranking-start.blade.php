@extends('game.layout')

@section('title', 'Ranking Mode PRO')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-6 sm:py-8">
    <div class="text-center mb-6 fade-in-up">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-slate-500 hover:text-slate-900 text-sm font-medium mb-3 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            <span>กลับหน้าหลัก</span>
        </a>
        <div class="mb-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-gradient-to-r from-[#6D28D9] to-[#F59E0B] text-white">
                <span>🏆</span>
                <span>PRO · 25 ข้อ · 20 วิ/ข้อ</span>
            </span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 heading-font">Ranking Mode</h1>
        <p class="text-slate-500 text-sm sm:text-base mt-1">แข่งขันจริงจัง 25 ข้อ ผสมทุกวิชา เข้าระบบอันดับ</p>
    </div>

    <div class="card-game rounded-2xl p-5 sm:p-7 text-center fade-in-up border-t-4 border-t-[#6D28D9]">
        <div class="w-16 h-16 mx-auto mb-4 bg-violet-50 rounded-2xl flex items-center justify-center text-3xl">🎲</div>
        <h2 class="text-lg sm:text-xl font-bold text-slate-900 mb-1.5 heading-font">ข้อสอบผสมจากทุกวิชา</h2>
        <p class="text-slate-500 text-sm mb-5">
            ระบบจะสุ่มข้อสอบจากทุกวิชาผสมกันในสัดส่วนเท่า ๆ กันเพื่อความยุติธรรม
        </p>

        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 mb-6 text-left">
            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3 text-center">วิชาที่จะผสมในข้อสอบ</h3>
            @if($availableSubjects->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($availableSubjects as $subject)
                        <div class="flex items-center gap-2.5 bg-white rounded-xl p-2.5 border border-slate-200/70">
                            <div class="w-8 h-8 bg-violet-50 text-violet-600 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-slate-900 text-sm font-semibold truncate">{{ $subject->name }}</p>
                                <p class="text-slate-400 text-xs">{{ $subject->questions_count }} ข้อ</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-slate-400 text-xs mt-3 text-center">
                    จำนวนข้อต่อวิชา: ประมาณ {{ floor(25 / $availableSubjects->count()) }}–{{ ceil(25 / $availableSubjects->count()) }} ข้อ
                </p>
            @else
                <p class="text-slate-400 text-center text-sm">ไม่มีวิชาที่เปิดให้เล่น</p>
            @endif
        </div>

        @if($availableSubjects->count() > 0)
            <form action="{{ route('game.start-ranking') }}" method="POST">
                @csrf
                <button type="submit" class="btn-game btn-danger-game btn-lg w-full sm:w-auto">
                    <span>🏆 เริ่มเกม Ranking Mode</span>
                </button>
            </form>
        @else
            <a href="{{ route('home') }}" class="btn-game btn-primary-game">กลับเลือกโหมดใหม่</a>
        @endif
    </div>
</div>
@endsection

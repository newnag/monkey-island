@extends('game.layout')

@section('title', 'เลือกวิชา')

@section('content')
@php
    $modeMeta = match($mode) {
        'single' => ['emoji' => '🎯', 'title' => 'Single Mode', 'desc' => 'ทำข้อสอบ 10 ข้อ · 30 วิ/ข้อ เหมาะสำหรับฝึกฝน', 'badge' => 'bg-blue-50 text-[#2563EB]', 'btn' => 'btn-primary-game', 'required' => 10],
        'mixed' => ['emoji' => '🔥', 'title' => 'Mixed Mode', 'desc' => 'ทำข้อสอบ 20 ข้อ · 30 วิ/ข้อ ท้าทายต่อเนื่อง', 'badge' => 'bg-orange-50 text-[#EA580C]', 'btn' => 'btn-secondary-game', 'required' => 20],
        'fun' => ['emoji' => '🎉', 'title' => 'Fun Mode', 'desc' => 'เล่นสนุก ๆ 15 ข้อ · 45 วิ/ข้อ ไม่กดดัน', 'badge' => 'bg-emerald-50 text-[#10B981]', 'btn' => 'btn-success-game', 'required' => 15],
        'ranking' => ['emoji' => '🏆', 'title' => 'Ranking Mode PRO', 'desc' => 'แข่งขันจริงจัง 25 ข้อ · 20 วิ/ข้อ เข้าระบบอันดับ', 'badge' => 'bg-violet-50 text-[#6D28D9]', 'btn' => 'btn-danger-game', 'required' => 25],
        default => ['emoji' => '🎯', 'title' => ucfirst($mode).' Mode', 'desc' => 'เลือกวิชาเพื่อเริ่มทำข้อสอบ', 'badge' => 'bg-blue-50 text-[#2563EB]', 'btn' => 'btn-primary-game', 'required' => 10],
    };
@endphp

<div class="max-w-2xl mx-auto px-4 py-6 sm:py-8">
    <!-- Header -->
    <div class="text-center mb-6 fade-in-up">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-slate-500 hover:text-slate-900 text-sm font-medium mb-3 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            <span>กลับหน้าหลัก</span>
        </a>
        <div class="mb-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $modeMeta['badge'] }}">
                <span>{{ $modeMeta['emoji'] }}</span>
                <span>{{ $modeMeta['required'] }} ข้อ</span>
            </span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 heading-font">
            {{ $modeMeta['title'] }}
        </h1>
        <p class="text-slate-500 text-sm sm:text-base mt-1">{{ $modeMeta['desc'] }}</p>
    </div>

    <!-- Subject Selection -->
    <div class="card-game rounded-2xl p-5 sm:p-7 fade-in-up">
        <h2 class="text-base sm:text-lg font-bold text-slate-900 mb-4 text-center heading-font">
            เลือกวิชาที่ต้องการทำข้อสอบ
        </h2>

        <form id="start-game-form" class="space-y-4" data-start-url="{{ route('game.start') }}">
            @csrf
            <input type="hidden" name="mode" value="{{ $mode }}">

            <div class="space-y-3">
                @foreach($subjects as $subject)
                    @if($subject->questions_count >= $modeMeta['required'])
                        <label class="block">
                            <input type="radio" name="subject_id" value="{{ $subject->id }}" class="sr-only" required>
                            <div class="subject-card cursor-pointer p-4 rounded-xl border-2 border-slate-200 bg-slate-50/70 hover:bg-blue-50/60 hover:border-blue-400 transition-all duration-200">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <h3 class="text-base font-bold text-slate-900 truncate">{{ $subject->name }}</h3>
                                        @if($subject->description)
                                            <p class="text-slate-500 text-xs sm:text-sm mt-0.5 line-clamp-2">{{ $subject->description }}</p>
                                        @endif
                                        <p class="text-slate-400 text-xs mt-1">มีข้อสอบ {{ $subject->questions_count }} ข้อ</p>
                                    </div>
                                    <div class="w-11 h-11 bg-blue-100/80 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    </div>
                                </div>
                            </div>
                        </label>
                    @else
                        <div class="p-4 rounded-xl bg-slate-100 border border-slate-200 cursor-not-allowed opacity-60">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="text-base font-bold text-slate-500 truncate">{{ $subject->name }}</h3>
                                    <p class="text-slate-400 text-xs mt-0.5">มีข้อสอบ {{ $subject->questions_count }} ข้อ (ต้องการ {{ $modeMeta['required'] }} ข้อ)</p>
                                </div>
                                <div class="w-11 h-11 bg-slate-200 text-slate-400 rounded-xl flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            @if($subjects->where('questions_count', '>=', $modeMeta['required'])->count() > 0)
                <div class="text-center pt-4">
                    <button type="submit" id="start-button" disabled
                        class="btn-game {{ $modeMeta['btn'] }} btn-lg w-full sm:w-auto disabled:opacity-40 disabled:cursor-not-allowed">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/></svg>
                        <span>เริ่มเกม</span>
                    </button>
                </div>
            @else
                <div class="text-center pt-4">
                    <p class="text-slate-500 text-sm mb-4">ไม่มีวิชาที่มีข้อสอบเพียงพอสำหรับโหมดนี้</p>
                    <a href="{{ route('home') }}" class="btn-game btn-primary-game">กลับเลือกโหมดใหม่</a>
                </div>
            @endif
        </form>
    </div>

    <!-- Game Rules -->
    <div class="card-game rounded-2xl p-5 mt-5 fade-in-up">
        <h3 class="text-sm font-bold text-slate-900 mb-3 heading-font">กฎการเล่น</h3>
        <ul class="text-slate-600 text-sm space-y-1.5">
            <li class="flex items-start gap-2"><span class="text-emerald-500 font-bold">✓</span> ตอบคำถามให้ถูกต้องภายในเวลาที่กำหนด</li>
            <li class="flex items-start gap-2"><span class="text-emerald-500 font-bold">✓</span> มีตัวช่วย 4 ตัว (50:50, ถามผู้ชม, +30 วิ, ข้ามข้อ) ใช้ได้ตัวละครั้ง</li>
            <li class="flex items-start gap-2"><span class="text-emerald-500 font-bold">✓</span> คำตอบถูก = 1 คะแนน · คำถามและตัวเลือกสุ่มใหม่ทุกครั้ง</li>
            @if($mode === 'ranking')
                <li class="flex items-start gap-2 font-semibold text-violet-700"><span>🏆</span> โหมด Ranking บันทึกคะแนนเข้าระบบอันดับ</li>
            @endif
        </ul>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/game-play.js') }}"></script>
@endpush
@endsection

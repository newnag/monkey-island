@extends('game.layout')

@section('title', 'กำลังเล่นเกม')

@push('styles')
<style>
    .progress-ring { transform: rotate(-90deg); }
    .progress-ring-circle { transition: stroke-dashoffset 0.5s ease-out; }

    .timer-danger {
        border-color: #ef4444 !important;
        background-color: #fef2f2 !important;
    }

    .option-card {
        transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.15s ease, box-shadow 0.18s ease;
    }
    .option-card:not(:disabled):hover {
        border-color: #2563eb;
        background-color: #eff6ff;
    }
    .option-card.selected {
        border-color: #2563eb !important;
        background-color: #eff6ff !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
    }
    .option-card.selected .option-badge {
        background-color: #2563eb !important;
        color: #ffffff !important;
    }
    .option-card.correct {
        border-color: #10b981 !important;
        background-color: #ecfdf5 !important;
    }
    .option-card.correct .option-badge {
        background-color: #10b981 !important;
        color: #ffffff !important;
    }
    .option-card.incorrect {
        border-color: #ef4444 !important;
        background-color: #fef2f2 !important;
    }
    .option-card.incorrect .option-badge {
        background-color: #ef4444 !important;
        color: #ffffff !important;
    }
    .option-card:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .helper-pill {
        transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
    }
    .helper-pill:hover:not(:disabled) {
        transform: translateY(-1px);
    }
    .helper-pill:disabled {
        opacity: 0.4;
        cursor: not-allowed;
        filter: grayscale(80%);
    }
</style>
@endpush

@php
    $initialGameData = [
        'sessionId' => $sessionId,
        'csrfToken' => csrf_token(),
        'mode' => $mode,
        'totalQuestions' => $totalQuestions,
        'currentQuestionNumber' => $currentQuestionIndex + 1,
        'timeLimit' => $timeLimit,
        'score' => $session->total_score ?? 0,
        'helpersUsed' => $helpersUsed,
        'storageBaseUrl' => rtrim(Storage::url(''), '/'),
        'question' => [
            'id' => $question->id,
            'question_text' => $question->question_text,
            'option_a' => $question->option_a,
            'option_b' => $question->option_b,
            'option_c' => $question->option_c,
            'option_d' => $question->option_d,
            'image_path' => $question->image_path,
            'difficulty' => $question->difficulty ?? null,
            'subject_name' => $question->subject_name ?? null,
        ],
    ];

    $modeAccent = match($mode) {
        'single' => '#2563EB',
        'mixed' => '#EA580C',
        'fun' => '#10B981',
        'ranking' => '#6D28D9',
        default => '#2563EB',
    };
@endphp

@section('content')
<div id="game-root" x-data="gameQuestion(@js($initialGameData))">
    <div id="game-container" class="max-w-3xl mx-auto px-4 py-4 sm:py-6">

        <!-- Quiz Arena Header: Progress + Score + Timer Ring -->
        <div class="card-game rounded-2xl p-4 sm:p-5 mb-4 fade-in-up">
            <div class="flex items-center justify-between gap-3">
                <!-- Left: Question Ring & Score -->
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div class="relative shrink-0">
                        <svg class="progress-ring w-12 h-12 sm:w-14 sm:h-14" viewBox="0 0 60 60">
                            <circle class="text-slate-200" stroke="currentColor" stroke-width="5" fill="none" r="25" cx="30" cy="30"/>
                            <circle class="progress-ring-circle" style="color: {{ $modeAccent }}" stroke="currentColor" stroke-width="5" fill="none" r="25" cx="30" cy="30"
                                    stroke-dasharray="{{ 2 * 3.14159 * 25 }}"
                                    :stroke-dashoffset="ringOffset"
                                    stroke-linecap="round"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-xs sm:text-sm font-extrabold text-slate-900" id="current-question" x-text="currentQuestionNumber">{{ $currentQuestionIndex + 1 }}</span>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <div class="text-xs text-slate-500 font-medium">
                            ข้อ <span id="current-question-display" class="font-bold text-slate-900" x-text="currentQuestionNumber">{{ $currentQuestionIndex + 1 }}</span>/<span x-text="totalQuestions">{{ $totalQuestions }}</span>
                        </div>
                        <div class="inline-flex items-center gap-1.5 mt-0.5 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-xs sm:text-sm font-bold">
                            <span>⭐</span>
                            <span id="current-score" x-text="score">{{ $session->total_score ?? 0 }}</span>
                            <span class="text-amber-600/80 font-medium">คะแนน</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Timer Pill -->
                <div id="timer"
                     class="flex items-center gap-2 px-3.5 py-2 rounded-2xl border-2 border-slate-200 bg-slate-50 transition-colors shrink-0"
                     :class="{ 'timer-danger': timeLeft <= 10 }">
                    <svg class="w-5 h-5" :class="timeLeft <= 10 ? 'text-red-500' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="text-right">
                        <div class="text-[10px] font-semibold uppercase tracking-wider" :class="timeLeft <= 10 ? 'text-red-500' : 'text-slate-400'">เวลา</div>
                        <div id="time-left" class="text-xl sm:text-2xl font-extrabold tabular-nums leading-none" :class="timeLeft <= 10 ? 'text-red-600' : 'text-slate-900'" x-text="timeLeft">{{ $timeLimit }}</div>
                    </div>
                </div>
            </div>

            <!-- Linear Progress Bar -->
            <div class="mt-3.5">
                <div class="flex justify-between items-center text-xs text-slate-500 mb-1.5">
                    <span>ความคืบหน้า</span>
                    <span class="font-bold text-slate-700" x-text="progressPercent + '%'">{{ round((($currentQuestionIndex + 1) / $totalQuestions) * 100) }}%</span>
                </div>
                <div class="w-full bg-slate-200/80 rounded-full h-2 overflow-hidden">
                    <div id="progress-bar"
                         class="h-full rounded-full transition-all duration-500 ease-out"
                         style="background-color: {{ $modeAccent }}"
                         :style="`width: ${progressPercent}%`">
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Pill Helpers -->
        <div class="grid grid-cols-4 gap-2 sm:gap-3 mb-4 fade-in-up">
            <button id="helper-fifty-fifty" type="button"
                    class="helper-pill flex items-center justify-center gap-1.5 py-2.5 px-2 sm:px-3 rounded-full bg-white border border-orange-200 text-orange-700 hover:bg-orange-50 shadow-sm text-xs sm:text-sm font-bold"
                    data-helper="fifty_fifty" :disabled="helpersUsed.fifty_fifty || interactionLocked"
                    @click="useHelper('fifty_fifty')">
                <span>✂️</span><span>50:50</span>
            </button>
            <button id="helper-audience" type="button"
                    class="helper-pill flex items-center justify-center gap-1.5 py-2.5 px-2 sm:px-3 rounded-full bg-white border border-blue-200 text-blue-700 hover:bg-blue-50 shadow-sm text-xs sm:text-sm font-bold"
                    data-helper="ask_audience" :disabled="helpersUsed.ask_audience || interactionLocked"
                    @click="useHelper('ask_audience')">
                <span>👥</span><span>ถามผู้ชม</span>
            </button>
            <button id="helper-extra-time" type="button"
                    class="helper-pill flex items-center justify-center gap-1.5 py-2.5 px-2 sm:px-3 rounded-full bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-50 shadow-sm text-xs sm:text-sm font-bold"
                    data-helper="extra_time" :disabled="helpersUsed.extra_time || interactionLocked"
                    @click="useHelper('extra_time')">
                <span>⏱️</span><span>+30 วิ</span>
            </button>
            <button id="helper-skip" type="button"
                    class="helper-pill flex items-center justify-center gap-1.5 py-2.5 px-2 sm:px-3 rounded-full bg-white border border-violet-200 text-violet-700 hover:bg-violet-50 shadow-sm text-xs sm:text-sm font-bold"
                    data-helper="skip" :disabled="helpersUsed.skip || interactionLocked"
                    @click="useHelper('skip')">
                <span>⏭️</span><span>ข้ามข้อ</span>
            </button>
        </div>

        <!-- Question & Options Card -->
        <div class="card-game rounded-2xl overflow-hidden mb-5 fade-in-up">
            <div class="p-5 sm:p-6 border-b border-slate-100 bg-slate-50/60">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 rounded-xl text-white font-extrabold text-sm flex items-center justify-center shrink-0" style="background-color: {{ $modeAccent }}">Q</span>
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900 leading-relaxed heading-font" x-text="question.question_text">
                        {{ $question->question_text }}
                    </h2>
                </div>
            </div>

            <!-- Optional Question Image -->
            <div class="px-5 sm:px-6 pt-4" x-show="imageUrl" x-cloak>
                <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50">
                    <img :src="imageUrl" alt="ภาพประกอบคำถาม" loading="lazy" decoding="async"
                         class="w-full h-auto max-h-56 object-contain mx-auto">
                </div>
            </div>

            <!-- Large Touch-Friendly A-D Option Buttons -->
            <div class="p-4 sm:p-6 space-y-3">
                <template x-for="opt in visibleOptions" :key="opt.key">
                    <button type="button"
                            class="option-card answer-option w-full min-h-[58px] text-left p-3.5 sm:p-4 rounded-xl border-2 border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 group"
                            :class="optionClasses(opt.key)"
                            :disabled="hiddenOptions.includes(opt.key) || interactionLocked"
                            :data-answer="opt.key" :data-index="opt.index"
                            @click="selectAnswer(opt.key)">
                        <div class="flex items-center gap-3.5">
                            <span class="option-badge shrink-0 w-10 h-10 rounded-xl bg-slate-100 text-slate-700 font-extrabold text-base flex items-center justify-center transition-colors"
                                  x-text="optionLetter(opt.key)"></span>
                            <span class="option-text flex-1 text-base sm:text-[17px] font-medium text-slate-800 leading-snug" x-text="opt.text"></span>
                        </div>
                    </button>
                </template>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row justify-center gap-3 fade-in-up">
            <button id="submit-answer" type="button"
                    class="flex-1 sm:flex-none btn-game btn-primary-game btn-lg disabled:opacity-40 disabled:cursor-not-allowed"
                    :disabled="!selectedAnswer || interactionLocked"
                    @click="submitAnswer()">
                <span x-text="submitting ? 'กำลังตรวจสอบ...' : 'ส่งคำตอบ'">ส่งคำตอบ</span>
            </button>

            <button id="quit-game" type="button"
                    class="btn-game btn-ghost-game text-red-600 hover:bg-red-50 hover:text-red-700 border-red-200"
                    @click="document.getElementById('quit-confirm-modal') ? document.getElementById('quit-confirm-modal').showModal() : (confirm('คุณต้องการออกจากเกมหรือไม่?') && quitGame())">
                <span>ออกจากเกม</span>
            </button>
        </div>
    </div>

    <!-- Helper Modals -->
    @include('game.partials.helper-modals')
</div>

@push('scripts')
<script src="{{ asset('js/game-question.js') }}"></script>
@endpush
@endsection

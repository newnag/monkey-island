{{-- Helper Modals (Native <dialog> with Tailwind styling, no DaisyUI) --}}

<style>
    /* Native dialog backdrop */
    dialog::backdrop {
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    /* Centered dialog styling */
    dialog {
        border: none;
        border-radius: 1.5rem;
        padding: 0;
        max-width: min(90vw, 32rem);
        width: 100%;
        background: white;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        overflow: hidden;
    }
    dialog[open] {
        animation: dialogFadeIn 0.3s ease-out;
    }
    @keyframes dialogFadeIn {
        from { opacity: 0; transform: scale(0.95) translateY(10px); }
        to { opacity: 1; transform: scale(1) translateY(0); }
    }
    /* Responsive: bottom sheet on mobile */
    @media (max-width: 639px) {
        dialog {
            margin: auto 0 0 0;
            max-width: 100%;
            border-radius: 1.5rem 1.5rem 0 0;
            max-height: 85vh;
        }
    }
    @media (min-width: 640px) {
        dialog {
            margin: auto;
            max-width: 32rem;
        }
        dialog#audience-modal {
            max-width: 40rem;
        }
    }
</style>

<!-- Ask Audience Modal -->
<dialog id="audience-modal">
    <!-- Modal Header -->
    <div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-4 sm:p-6">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center">
                <span aria-hidden="true" class="inline-block mr-1">👥</span>
            </div>
            <div>
                <h3 class="font-bold text-lg sm:text-xl text-white">ผลการสำรวจจากผู้ชม</h3>
                <p class="text-blue-100 text-sm">จากผู้ชม 100 คน</p>
            </div>
        </div>
    </div>
    
    <!-- Chart Content -->
    <div id="audience-chart" class="p-4 sm:p-6">
        <div class="space-y-4">
            @foreach(['A', 'B', 'C', 'D'] as $opt)
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-100 to-indigo-200 flex items-center justify-center font-bold text-indigo-600">
                    {{ $opt }}
                </div>
                <div class="flex-1">
                    <div class="w-full bg-gray-200 rounded-full h-6 overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-400 to-indigo-500 h-full rounded-full transition-all duration-1000 flex items-center justify-end pr-2"
                             data-audience-bar="{{ strtolower($opt) }}"
                             :style="`width: ${audiencePercent('option_{{ strtolower($opt) }}')}%`">
                            <span class="text-white text-xs font-bold" data-audience-percent="{{ strtolower($opt) }}" x-text="`${audiencePercent('option_{{ strtolower($opt) }}')}%`">0%</span>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    
    <div class="p-4 sm:p-6 pt-0">
        <div class="text-center text-gray-500 text-sm mb-4">
            <span aria-hidden="true" class="inline-block mr-1">ℹ️</span>
            ข้อมูลนี้เป็นเพียงการประมาณการจากผู้ชม
        </div>
        
        <div class="flex justify-center">
            <form method="dialog">
                <button class="w-full sm:w-auto px-8 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 hover:from-blue-600 hover:to-indigo-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all duration-300">
                    <span aria-hidden="true" class="inline-block mr-1">✓</span>
                    เข้าใจแล้ว
                </button>
            </form>
        </div>
    </div>
</dialog>

<!-- Confirmation Modal (Quit Game) -->
<dialog id="quit-confirm-modal">
    <!-- Modal Header -->
    <div class="bg-gradient-to-r from-red-500 to-orange-500 p-6 text-center">
        <div class="w-16 h-16 bg-white border border-slate-200 shadow-sm rounded-3xl flex items-center justify-center mx-auto mb-3">
            <span aria-hidden="true" class="inline-block mr-1">⚠️</span>
        </div>
        <h3 class="font-bold text-xl text-white">ออกจากเกม?</h3>
    </div>
    
    <div class="p-6">
        <p class="text-center text-gray-600 mb-6">
            คุณต้องการออกจากเกมหรือไม่?<br>
            <span class="text-sm text-gray-500">คะแนนที่ได้จะถูกบันทึก</span>
        </p>
        
        <div class="flex flex-col sm:flex-row gap-3">
            <form method="dialog" class="flex-1">
                <button class="w-full py-3 px-6 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl transition-all duration-300">
                    <span aria-hidden="true" class="inline-block mr-1">←</span>
                    กลับไปเล่นต่อ
                </button>
            </form>
            <button class="flex-1 py-3 px-6 bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all duration-300"
                    type="button" @click="quitGame()">
                
                ออกจากเกม
            </button>
        </div>
    </div>
</dialog>

<!-- Loading Modal -->
<dialog id="loading-modal">
    <div class="text-center p-8">
        <div class="relative w-20 h-20 mx-auto mb-4">
            <div class="absolute inset-0 border-4 border-indigo-200 rounded-full"></div>
            <div class="absolute inset-0 border-4 border-indigo-500 rounded-full border-t-transparent animate-spin"></div>
        </div>
        <h3 class="font-bold text-lg text-gray-800 mb-1">กำลังโหลด...</h3>
        <p class="text-gray-500 text-sm">กรุณารอสักครู่</p>
    </div>
</dialog>

<!-- Result Modal -->
<dialog id="result-modal">
    <!-- Success/Fail Header -->
    <div id="result-header" class="p-6 text-center"
         :class="lastCorrect ? 'bg-gradient-to-r from-emerald-500 to-green-600' : 'bg-gradient-to-r from-red-500 to-rose-600'">
        <div id="result-icon" class="w-20 h-20 bg-white border border-slate-200 shadow-sm rounded-3xl flex items-center justify-center mx-auto mb-4 animate-scale-in">
            <span class="text-3xl text-white font-extrabold" x-text="lastCorrect ? '✓' : '✕'"></span>
        </div>
        <h3 id="result-title" class="font-bold text-2xl mb-2 text-white" x-text="lastCorrect ? 'ถูกต้อง!' : 'ผิด!'"></h3>
        <p id="result-message" class="text-lg" :class="lastCorrect ? 'text-emerald-100' : 'text-red-100'"
           x-text="lastCorrect ? 'เยี่ยมมาก! คุณตอบถูก' : `คำตอบที่ถูกต้องคือ ${correctAnswer ? optionLetter(correctAnswer) : ''}`"></p>
    </div>

    <!-- Score Display -->
    <div class="px-6 pb-6">
        <div id="score-change" class="bg-gray-50 rounded-2xl p-4 mb-4 text-center">
            <div class="text-gray-500 text-sm mb-1">คะแนนที่ได้</div>
            <div id="score-value" class="text-3xl font-bold" :class="lastCorrect ? 'text-emerald-600' : 'text-red-600'"
                 x-text="lastCorrect ? `+${lastPointsEarned}` : '0'"></div>
        </div>

        <button id="next-question-btn" type="button" @click="proceedNext()"
                class="w-full py-4 px-6 bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all duration-300">
            <span id="next-btn-text" x-text="pendingFinished ? 'ดูผลลัพธ์' : 'คำถามถัดไป'">คำถามถัดไป</span>
            
        </button>
    </div>
</dialog>

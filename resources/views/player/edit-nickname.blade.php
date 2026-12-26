@extends('game.layout')

@section('title', 'แก้ไขชื่อเล่น')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-8">
    <div class="max-w-md w-full">
        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-slate-500 hover:text-slate-900 text-sm mb-4 transition">
                <span aria-hidden="true" class="inline-block mr-1">←</span> กลับหน้าแรก
            </a>
            <div class="w-20 h-20 mx-auto mb-4 bg-white border border-slate-200 shadow-sm rounded-3xl flex items-center justify-center">
                <span class="text-4xl">✏️</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mb-1.5 heading-font">แก้ไขชื่อเล่น</h1>
            <p class="text-slate-500 text-sm sm:text-base">เปลี่ยนชื่อเล่นใหม่ของคุณ</p>
        </div>

        <!-- Edit Nickname Form -->
        <div class="card-game rounded-2xl p-6 sm:p-8 fade-in-up">
            <form id="nickname-form" method="POST" action="{{ route('player.update-nickname') }}" data-original-nickname="{{ $player->nickname }}">
                @csrf
                <div class="space-y-6">
                    <div>
                        <label for="nickname" class="block text-sm font-bold text-gray-600 mb-1">
                            ชื่อเล่นปัจจุบัน
                        </label>
                        <p class="text-lg font-bold text-indigo-600 mb-4">{{ $player->nickname }}</p>
                        
                        <label for="nickname" class="block text-base font-bold text-gray-800 mb-3">
                            🏷️ ชื่อเล่นใหม่
                        </label>
                        <input 
                            type="text" 
                            id="nickname" 
                            name="nickname" 
                            value="{{ old('nickname', $player->nickname) }}"
                            placeholder="ใส่ชื่อเล่นใหม่ที่คุณต้องการ..." 
                            maxlength="20"
                            required
                            class="w-full px-4 py-3 rounded-xl border-2 border-gray-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 text-gray-800 text-lg transition-colors"
                            autocomplete="off"
                        >
                        <div class="flex items-center justify-between mt-2">
                            <p class="text-gray-400 text-xs">สูงสุด 20 ตัวอักษร</p>
                            <p class="text-gray-400 text-xs"><span id="char-count">0</span>/20</p>
                        </div>
                        @error('nickname')
                            <p class="text-red-500 text-sm mt-2 flex items-center gap-1">
                                 {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="flex gap-3">
                        <button 
                            type="submit" 
                            id="submit-btn"
                            class="btn-game btn-success-game flex-1 disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none"
                        >
                            <span aria-hidden="true" class="inline-block mr-1">💾</span> บันทึก
                        </button>
                        
                        <a href="{{ route('home') }}" 
                           class="btn-game btn-outline-game flex-1">
                            <span aria-hidden="true" class="inline-block mr-1">✕</span> ยกเลิก
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Info -->
        <div class="card-game rounded-2xl p-5 mt-5 fade-in-up">
            <h3 class="text-sm font-bold text-gray-700 mb-3">
                <span aria-hidden="true" class="inline-block mr-1">ℹ️</span>ข้อมูลเพิ่มเติม
            </h3>
            <ul class="text-gray-500 text-xs space-y-1.5">
                <li class="flex items-start gap-2">
                    <span aria-hidden="true" class="inline-block mr-1">✓</span>
                    การเปลี่ยนชื่อเล่นไม่กระทบคะแนนที่มีอยู่
                </li>
                <li class="flex items-start gap-2">
                    <span aria-hidden="true" class="inline-block mr-1">✓</span>
                    ชื่อเล่นใหม่จะแสดงในผลงานต่อไปนี้
                </li>
                <li class="flex items-start gap-2">
                    <span aria-hidden="true" class="inline-block mr-1">✓</span>
                    คุณสามารถเปลี่ยนชื่อเล่นได้ตลอดเวลา
                </li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/nickname-edit.js') }}"></script>
@endpush
@endsection

@extends('game.layout')

@section('title', 'ตั้งชื่อเล่น')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-8">
    <div class="max-w-md w-full">
        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <div class="w-20 h-20 mx-auto mb-4 bg-white/20 backdrop-blur rounded-full flex items-center justify-center">
                <span class="text-4xl">🎮</span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-white mb-2 heading-font drop-shadow-lg">ยินดีต้อนรับ!</h1>
            <p class="text-white/70">ตั้งชื่อเล่นเพื่อเริ่มต้นการผจญภัย</p>
        </div>

        <!-- Nickname Form -->
        <div class="card-game rounded-2xl p-6 sm:p-8 fade-in-up">
            <form id="nickname-form" method="POST" action="{{ route('player.setup-nickname') }}">
                @csrf
                <div class="space-y-6">
                    <div>
                        <label for="nickname" class="block text-base font-bold text-gray-800 mb-3">
                            🏷️ ชื่อเล่นของคุณ
                        </label>
                        <input 
                            type="text" 
                            id="nickname" 
                            name="nickname" 
                            placeholder="ใส่ชื่อเล่นที่คุณต้องการ..." 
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
                                <i class="fas fa-exclamation-circle"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <button 
                        type="submit" 
                        id="submit-btn"
                        disabled
                        class="btn-game btn-success-game w-full btn-lg disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none"
                    >
                        <i class="fas fa-rocket"></i> เริ่มเล่น
                    </button>
                </div>
            </form>
        </div>

        <!-- Info -->
        <div class="card-game rounded-2xl p-5 mt-5 fade-in-up">
            <h3 class="text-sm font-bold text-gray-700 mb-3">
                <i class="fas fa-info-circle text-indigo-400 mr-1.5"></i>ข้อมูลเพิ่มเติม
            </h3>
            <ul class="text-gray-500 text-xs space-y-1.5">
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-green-400 mt-0.5"></i>
                    ชื่อเล่นจะถูกบันทึกไว้ในเครื่องของคุณ
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-green-400 mt-0.5"></i>
                    คุณสามารถเปลี่ยนชื่อเล่นได้ภายหลัง
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-green-400 mt-0.5"></i>
                    ชื่อเล่นจะแสดงในกระดานคะแนน
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-green-400 mt-0.5"></i>
                    ไม่ต้องลงทะเบียนหรือใส่รหัสผ่าน
                </li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('nickname-form');
    const submitBtn = document.getElementById('submit-btn');
    const nicknameInput = document.getElementById('nickname');
    const charCount = document.getElementById('char-count');

    nicknameInput.focus();

    nicknameInput.addEventListener('input', function() {
        const length = this.value.length;
        charCount.textContent = length;
        
        if (length > 0 && length <= 20) {
            submitBtn.disabled = false;
            charCount.className = 'text-indigo-500 font-semibold';
        } else {
            submitBtn.disabled = true;
            charCount.className = length > 20 ? 'text-red-500 font-semibold' : '';
        }
    });

    form.addEventListener('submit', function(e) {
        const nickname = nicknameInput.value.trim();
        
        if (!nickname || nickname.length > 20) {
            e.preventDefault();
            alert('กรุณาใส่ชื่อเล่นที่ถูกต้อง (1-20 ตัวอักษร)');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    });
});
</script>
@endpush
@endsection

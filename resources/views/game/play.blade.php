@extends('game.layout')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-8">
    <div class="max-w-2xl w-full">
        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-white/70 hover:text-white text-sm mb-4 transition">
                <i class="fas fa-arrow-left text-xs"></i> กลับหน้าแรก
            </a>
            <h1 class="text-4xl sm:text-5xl font-extrabold text-white mb-2 heading-font drop-shadow-lg">
                @switch($mode)
                    @case('single') 🎯 Single Mode @break
                    @case('mixed') 🔥 Mixed Mode @break
                    @case('fun') 🎉 Fun Mode @break
                    @case('ranking') 🏆 Ranking Mode @break
                @endswitch
            </h1>
            <p class="text-white/70">
                @switch($mode)
                    @case('single') ทำข้อสอบ 10 ข้อ เหมาะสำหรับฝึกฝน @break
                    @case('mixed') ทำข้อสอบ 20 ข้อ คำถามหลากหลาย @break
                    @case('fun') เล่นสนุก ๆ 15 ข้อ ไม่นับคะแนน @break
                    @case('ranking') แข่งขันจริงจัง 25 ข้อ เข้าระบบอันดับ @break
                @endswitch
            </p>
        </div>

        <!-- Subject Selection -->
        <div class="card-game rounded-2xl p-6 sm:p-8 fade-in-up">
            <h2 class="text-xl font-bold text-gray-800 mb-6 text-center heading-font">
                <i class="fas fa-hand-pointer text-indigo-500 mr-2"></i>เลือกวิชาที่ต้องการทำข้อสอบ
            </h2>
            
            <form id="start-game-form" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="{{ $mode }}">
                
                <div class="space-y-3">
                    @foreach($subjects as $subject)
                        @php
                            $requiredQuestions = match($mode) {
                                'single' => 10,
                                'mixed' => 20,
                                'fun' => 15,
                                'ranking' => 25,
                                default => 10
                            };
                        @endphp
                        @if($subject->questions_count >= $requiredQuestions)
                            <label class="block">
                                <input type="radio" name="subject_id" value="{{ $subject->id }}" class="sr-only" required>
                                <div class="subject-card cursor-pointer p-4 rounded-xl border-2 border-gray-200 bg-gray-50 hover:bg-indigo-50 hover:border-indigo-300 transition-all duration-300">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h3 class="text-lg font-bold text-gray-800">{{ $subject->name }}</h3>
                                            @if($subject->description)
                                                <p class="text-gray-500 text-sm">{{ $subject->description }}</p>
                                            @endif
                                            <p class="text-gray-400 text-xs mt-1">
                                                <i class="fas fa-file-alt mr-1"></i>มีข้อสอบ {{ $subject->questions_count }} ข้อ
                                            </p>
                                        </div>
                                        <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center flex-shrink-0 ml-3">
                                            <i class="fas fa-book text-indigo-500 text-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        @else
                            <div class="p-4 rounded-xl bg-gray-100 cursor-not-allowed opacity-50">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-400">{{ $subject->name }}</h3>
                                        <p class="text-gray-400 text-sm">ข้อสอบไม่เพียงพอสำหรับโหมดนี้</p>
                                        <p class="text-gray-400 text-xs mt-1">
                                            มีข้อสอบ {{ $subject->questions_count }} ข้อ (ต้องการ {{ $requiredQuestions }} ข้อ)
                                        </p>
                                    </div>
                                    <div class="w-12 h-12 bg-gray-200 rounded-xl flex items-center justify-center flex-shrink-0 ml-3">
                                        <i class="fas fa-lock text-gray-400"></i>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                @php
                    $requiredQuestions = match($mode) {
                        'single' => 10,
                        'mixed' => 20,
                        'fun' => 15,
                        'ranking' => 25,
                        default => 10
                    };
                @endphp
                
                @if($subjects->where('questions_count', '>=', $requiredQuestions)->count() > 0)
                    <div class="text-center mt-8">
                        <button type="submit" id="start-button" disabled
                            class="btn-game btn-success-game btn-lg disabled:opacity-40 disabled:cursor-not-allowed disabled:transform-none text-lg">
                            <i class="fas fa-rocket"></i> เริ่มเกม
                        </button>
                    </div>
                @else
                    <div class="text-center mt-8">
                        <p class="text-gray-500 mb-4">ไม่มีวิชาที่มีข้อสอบเพียงพอสำหรับโหมดนี้</p>
                        <a href="{{ route('home') }}" class="btn-game btn-primary-game">
                            กลับเลือกโหมดใหม่
                        </a>
                    </div>
                @endif
            </form>
        </div>

        <!-- Game Rules -->
        <div class="card-game rounded-2xl p-6 mt-6 fade-in-up">
            <h3 class="text-base font-bold text-gray-800 mb-3 heading-font">
                <i class="fas fa-clipboard-list text-indigo-500 mr-2"></i>กฎการเล่น
            </h3>
            <ul class="text-gray-600 text-sm space-y-1.5">
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    ตอบคำถามให้ถูกต้องภายในเวลาที่กำหนด
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    มีตัวช่วย 4 ตัว ใช้ได้คนละครั้งเดียว
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    คำตอบถูก = 1 คะแนน
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    คำถามและตัวเลือกจะถูกสุ่มทุกครั้ง
                </li>
                @if($mode === 'ranking')
                    <li class="flex items-start gap-2 font-semibold text-indigo-600">
                        <i class="fas fa-star text-indigo-400 mt-0.5 text-xs"></i>
                        โหมด Ranking จะบันทึกคะแนนเข้าระบบอันดับ
                    </li>
                @endif
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('start-game-form');
    const startButton = document.getElementById('start-button');
    const subjectCards = document.querySelectorAll('.subject-card');
    const radioButtons = document.querySelectorAll('input[name="subject_id"]');

    subjectCards.forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.parentElement.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                updateSelection();
            }
        });
    });

    radioButtons.forEach(radio => {
        radio.addEventListener('change', updateSelection);
    });

    function updateSelection() {
        subjectCards.forEach(card => {
            card.classList.remove('border-indigo-500', 'bg-indigo-50', 'shadow-lg');
            card.classList.add('border-gray-200', 'bg-gray-50');
        });

        const selectedRadio = document.querySelector('input[name="subject_id"]:checked');
        if (selectedRadio) {
            const selectedCard = selectedRadio.parentElement.querySelector('.subject-card');
            selectedCard.classList.remove('border-gray-200', 'bg-gray-50');
            selectedCard.classList.add('border-indigo-500', 'bg-indigo-50', 'shadow-lg');
            startButton.disabled = false;
        } else {
            startButton.disabled = true;
        }
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        startButton.disabled = true;
        startButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังเริ่มเกม...';

        fetch('{{ route("game.start") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถเริ่มเกมได้'));
                startButton.disabled = false;
                startButton.innerHTML = '<i class="fas fa-rocket"></i> เริ่มเกม';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            startButton.disabled = false;
            startButton.innerHTML = '<i class="fas fa-rocket"></i> เริ่มเกม';
        });
    });
});
</script>
@endpush
@endsection

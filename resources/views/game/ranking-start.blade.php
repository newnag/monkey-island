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
                🏆 Ranking Mode
            </h1>
            <p class="text-white/70">แข่งขันจริงจัง 25 ข้อ เข้าระบบอันดับ</p>
        </div>

        <!-- Ranking Info Card -->
        <div class="card-game rounded-2xl p-6 sm:p-8 text-center fade-in-up">
            <div class="w-20 h-20 mx-auto mb-4 bg-amber-100 rounded-2xl flex items-center justify-center">
                <span class="text-4xl">🎲</span>
            </div>
            <h2 class="text-xl font-bold text-gray-800 mb-2 heading-font">ข้อสอบผสมจากทุกวิชา</h2>
            <p class="text-gray-500 text-sm mb-6">
                ระบบจะสุ่มข้อสอบจากทุกวิชาผสมกัน แต่ละวิชาจะมีจำนวนข้อเท่า ๆ กัน เพื่อความยุติธรรม
            </p>

            <!-- Available Subjects -->
            <div class="bg-indigo-50 rounded-xl p-4 mb-6 text-left">
                <h3 class="text-sm font-bold text-gray-700 mb-3 text-center">
                    <i class="fas fa-book-open text-indigo-500 mr-1.5"></i>วิชาที่จะผสมในข้อสอบ
                </h3>
                @if($availableSubjects->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($availableSubjects as $subject)
                            <div class="flex items-center gap-2 bg-white rounded-lg p-2.5 shadow-sm">
                                <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-book text-indigo-500 text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-gray-800 text-sm font-semibold truncate">{{ $subject->name }}</p>
                                    <p class="text-gray-400 text-xs">{{ $subject->questions_count }} ข้อ</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-gray-400 text-xs mt-3 text-center">
                        จำนวนข้อต่อวิชา: ประมาณ {{ floor(25 / $availableSubjects->count()) }}-{{ ceil(25 / $availableSubjects->count()) }} ข้อ
                    </p>
                @else
                    <p class="text-gray-400 text-center">ไม่มีวิชาที่เปิดให้เล่น</p>
                @endif
            </div>

            @if($availableSubjects->count() > 0)
                <form action="{{ route('game.start-ranking') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-game btn-success-game btn-lg text-lg">
                        <i class="fas fa-rocket"></i> เริ่มเกมข้อสอบผสม
                    </button>
                </form>
            @else
                <div class="text-center">
                    <p class="text-gray-500 mb-4">ไม่มีวิชาที่มีข้อสอบเพียงพอสำหรับโหมดนี้</p>
                    <a href="{{ route('home') }}" class="btn-game btn-primary-game">
                        กลับเลือกโหมดใหม่
                    </a>
                </div>
            @endif
        </div>

        <!-- Game Rules -->
        <div class="card-game rounded-2xl p-6 mt-6 fade-in-up">
            <h3 class="text-base font-bold text-gray-800 mb-3 heading-font">
                <i class="fas fa-clipboard-list text-indigo-500 mr-2"></i>กฎการเล่น Ranking Mode
            </h3>
            <ul class="text-gray-600 text-sm space-y-1.5">
                <li class="flex items-start gap-2"><i class="fas fa-dice text-indigo-400 mt-0.5 text-xs"></i> ข้อสอบสุ่มจากทุกวิชาผสมกัน</li>
                <li class="flex items-start gap-2"><i class="fas fa-balance-scale text-indigo-400 mt-0.5 text-xs"></i> แต่ละวิชามีจำนวนข้อเท่า ๆ กัน</li>
                <li class="flex items-start gap-2"><i class="fas fa-clock text-indigo-400 mt-0.5 text-xs"></i> เวลา 20 วินาทีต่อข้อ</li>
                <li class="flex items-start gap-2"><i class="fas fa-file-alt text-indigo-400 mt-0.5 text-xs"></i> ทั้งหมด 25 ข้อ</li>
                <li class="flex items-start gap-2"><i class="fas fa-bullseye text-indigo-400 mt-0.5 text-xs"></i> คำตอบถูก = 1 คะแนน</li>
                <li class="flex items-start gap-2"><i class="fas fa-hands-helping text-indigo-400 mt-0.5 text-xs"></i> มีตัวช่วย 4 ตัว ใช้ได้คนละครั้งเดียว</li>
                <li class="flex items-start gap-2 font-semibold text-amber-600"><i class="fas fa-trophy text-amber-400 mt-0.5 text-xs"></i> คะแนนจะบันทึกเข้าระบบอันดับ</li>
                <li class="flex items-start gap-2"><i class="fas fa-chart-bar text-indigo-400 mt-0.5 text-xs"></i> อันดับจัดตามคะแนน แล้วตามเวลาที่ใช้</li>
            </ul>
        </div>
    </div>
</div>
@endsection

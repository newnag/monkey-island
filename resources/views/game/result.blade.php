@extends('game.layout')

@section('title', 'ผลการเล่นเกม')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-4xl mx-auto">

        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-white/20 backdrop-blur-sm mb-4">
                <i class="fas fa-trophy text-yellow-300 text-4xl"></i>
            </div>
            <h1 class="text-4xl sm:text-5xl font-bold text-white heading-font mb-3">
                เกมจบแล้ว!
            </h1>
            <p class="text-lg text-white/80">ขอแสดงความยินดีกับผลการเล่นของคุณ</p>
        </div>

        <!-- Score Card -->
        <div class="card-game rounded-3xl p-6 sm:p-8 mb-8 fade-in-up" style="animation-delay: 0.1s">
            <h2 class="text-2xl sm:text-3xl font-bold text-gray-800 text-center mb-6 heading-font">
                <i class="fas fa-chart-bar text-indigo-500 mr-2"></i>สรุปผลคะแนน
            </h2>
            
            <!-- Score Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
                <div class="bg-gradient-to-br from-emerald-500 to-green-600 rounded-2xl p-5 text-white text-center shadow-lg">
                    <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-star text-xl"></i>
                    </div>
                    <div class="text-4xl font-bold mb-1">{{ $gameSession->score }}</div>
                    <div class="text-sm text-green-100">คะแนนรวม</div>
                </div>
                
                <div class="bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl p-5 text-white text-center shadow-lg">
                    <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-question-circle text-xl"></i>
                    </div>
                    <div class="text-4xl font-bold mb-1">{{ $gameSession->current_question_index }}</div>
                    <div class="text-sm text-blue-100">ข้อที่ทำไป</div>
                </div>
                
                <div class="bg-gradient-to-br from-purple-500 to-pink-600 rounded-2xl p-5 text-white text-center shadow-lg">
                    <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-percentage text-xl"></i>
                    </div>
                    <div class="text-4xl font-bold mb-1">
                        {{ $gameSession->current_question_index > 0 ? number_format(($gameSession->score / $gameSession->current_question_index) * 100, 1) : 0 }}%
                    </div>
                    <div class="text-sm text-purple-100">เปอร์เซ็นต์ถูกต้อง</div>
                </div>
            </div>

            <!-- Game Details -->
            <div class="bg-gray-50 rounded-2xl p-5 mb-6">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-info-circle text-indigo-500"></i>
                    รายละเอียดการเล่น
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                    <div class="text-center">
                        <div class="text-gray-500 mb-1">ระดับ</div>
                        <div class="font-semibold text-gray-800 capitalize">{{ $gameSession->mode }}</div>
                    </div>
                    <div class="text-center">
                        <div class="text-gray-500 mb-1">วิชา</div>
                        <div class="font-semibold text-gray-800">{{ $gameSession->subject->name ?? 'ทั่วไป' }}</div>
                    </div>
                    <div class="text-center">
                        <div class="text-gray-500 mb-1">เวลาที่ใช้</div>
                        <div class="font-semibold text-gray-800">
                            {{ $gameSession->started_at && $gameSession->completed_at ? $gameSession->started_at->diffForHumans($gameSession->completed_at, true) : '-' }}
                        </div>
                    </div>
                    <div class="text-center">
                        <div class="text-gray-500 mb-1">สถานะ</div>
                        <div class="font-semibold text-green-600">
                            <i class="fas fa-check-circle mr-1"></i>สำเร็จ
                        </div>
                    </div>
                </div>
            </div>

            <!-- Helpers Used -->
            <div class="bg-gray-50 rounded-2xl p-5">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center gap-2">
                    <i class="fas fa-magic text-purple-500"></i>
                    ตัวช่วยที่ใช้
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl {{ $gameSession->helper_fifty_fifty ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-400' }}">
                        <i class="fas fa-divide text-sm"></i>
                        <span class="text-sm font-medium">50:50</span>
                        @if($gameSession->helper_fifty_fifty)
                            <i class="fas fa-check text-xs ml-auto"></i>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl {{ $gameSession->helper_ask_audience ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-400' }}">
                        <i class="fas fa-users text-sm"></i>
                        <span class="text-sm font-medium">ถามผู้ชม</span>
                        @if($gameSession->helper_ask_audience)
                            <i class="fas fa-check text-xs ml-auto"></i>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl {{ $gameSession->helper_extra_time ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-400' }}">
                        <i class="fas fa-clock text-sm"></i>
                        <span class="text-sm font-medium">เพิ่มเวลา</span>
                        @if($gameSession->helper_extra_time)
                            <i class="fas fa-check text-xs ml-auto"></i>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 px-3 py-2 rounded-xl {{ $gameSession->helper_skip ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-400' }}">
                        <i class="fas fa-forward text-sm"></i>
                        <span class="text-sm font-medium">ข้าม</span>
                        @if($gameSession->helper_skip)
                            <i class="fas fa-check text-xs ml-auto"></i>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Leaderboard -->
        @if($gameSession->mode === 'ranking')
        <div class="card-game rounded-3xl p-6 sm:p-8 mb-8 fade-in-up" style="animation-delay: 0.2s">
            <h2 class="text-2xl sm:text-3xl font-bold text-gray-800 text-center mb-6 heading-font">
                <i class="fas fa-trophy text-yellow-500 mr-2"></i>อันดับคะแนน
            </h2>
            
            @if($leaderboard && count($leaderboard) > 0)
                <div class="space-y-3">
                    @foreach($leaderboard as $index => $entry)
                    <div class="flex items-center p-4 rounded-xl transition-all duration-200 hover:shadow-md
                        {{ $entry->player_name === $gameSession->player->name 
                            ? 'bg-gradient-to-r from-yellow-50 to-amber-50 border-2 border-yellow-300 shadow-md' 
                            : 'bg-gray-50 border border-gray-100' }}">
                        <div class="flex-shrink-0 w-12 text-center">
                            @if($index === 0)
                                <span class="text-2xl">🥇</span>
                            @elseif($index === 1)
                                <span class="text-2xl">🥈</span>
                            @elseif($index === 2)
                                <span class="text-2xl">🥉</span>
                            @else
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-gray-200 text-sm font-bold text-gray-600">{{ $index + 1 }}</span>
                            @endif
                        </div>
                        <div class="flex-1 ml-3">
                            <div class="font-semibold text-base {{ $entry->player_name === $gameSession->player->name ? 'text-yellow-800' : 'text-gray-800' }}">
                                {{ $entry->player_name }}
                                @if($entry->player_name === $gameSession->player->name)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-200 text-yellow-800 ml-1">คุณ</span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                {{ $entry->score }} คะแนน &bull; {{ $entry->created_at->diffForHumans() }}
                            </div>
                        </div>
                        <div class="text-xl font-bold {{ $entry->player_name === $gameSession->player->name ? 'text-yellow-700' : 'text-gray-600' }}">
                            {{ $entry->score }}
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                    <p>ยังไม่มีข้อมูลอันดับคะแนน</p>
                </div>
            @endif
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="text-center fade-in-up" style="animation-delay: 0.3s">
            <div class="flex flex-col sm:flex-row justify-center gap-3 sm:gap-4 mb-4">
                <a href="{{ route('game.index') }}" class="btn-game inline-flex items-center justify-center gap-2 px-8 py-4 rounded-2xl font-bold text-lg shadow-lg">
                    <i class="fas fa-redo"></i>
                    เล่นใหม่
                </a>
                <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 px-8 py-4 rounded-2xl font-bold text-lg bg-white/90 backdrop-blur-sm text-gray-700 hover:bg-white shadow-lg transition-all duration-200">
                    <i class="fas fa-home"></i>
                    กลับหน้าหลัก
                </a>
            </div>
            
            <button onclick="shareResult()" 
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-semibold bg-green-500 hover:bg-green-600 text-white shadow-md transition-all duration-200">
                <i class="fas fa-share-alt"></i>
                แชร์ผลคะแนน
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function shareResult() {
    if (navigator.share) {
        navigator.share({
            title: 'ผลคะแนนเกม Monkey Island',
            text: `ฉันทำคะแนนได้ {{ $gameSession->score }} คะแนนจากการเล่นเกม Monkey Island!`,
            url: window.location.origin
        });
    } else {
        const text = `ฉันทำคะแนนได้ {{ $gameSession->score }} คะแนนจากการเล่นเกม Monkey Island! ${window.location.origin}`;
        navigator.clipboard.writeText(text).then(() => {
            alert('คัดลอกผลคะแนนแล้ว!');
        });
    }
}
</script>
@endpush
@endsection

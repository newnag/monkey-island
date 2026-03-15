@extends('game.layout')

@section('content')
<div class="min-h-screen flex items-center justify-center px-4 py-8">
    <div class="max-w-4xl w-full">

        <!-- Welcome Header -->
        <div class="text-center mb-10 fade-in-up">
            @php
                $playerNickname = request()->cookie('player_nickname');
            @endphp
            
            @if($playerNickname)
                <div class="mb-3">
                    <span class="inline-block bg-white/20 text-white text-sm font-semibold px-4 py-1.5 rounded-full backdrop-blur">
                        👋 ยินดีต้อนรับกลับมา, <strong>{{ $playerNickname }}</strong>
                    </span>
                </div>
            @endif
            
            <h1 class="text-5xl sm:text-6xl lg:text-7xl font-extrabold text-white mb-4 heading-font drop-shadow-lg">
                🐵 Monkey Island
            </h1>
            <p class="text-lg sm:text-xl text-white/80 font-medium">
                เว็บไซต์ทำข้อสอบที่สนุกและมีความรู้
            </p>
        </div>

        <!-- Game Modes -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-8 fade-in-up">
            <!-- Single Mode -->
            <div class="card-game rounded-2xl p-6 text-center hover:scale-[1.02] transition-transform duration-300">
                <div class="w-16 h-16 mx-auto mb-4 bg-blue-100 rounded-2xl flex items-center justify-center">
                    <span class="text-3xl">🎯</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2 heading-font">Single Mode</h3>
                <p class="text-gray-500 text-sm mb-4">ทำข้อสอบ 10 ข้อ · เหมาะสำหรับฝึกฝน</p>
                <a href="{{ route('game.play', 'single') }}" 
                   class="btn-game btn-primary-game w-full">
                    <i class="fas fa-play text-xs"></i> เริ่มเล่น
                </a>
            </div>

            <!-- Mixed Mode -->
            <div class="card-game rounded-2xl p-6 text-center hover:scale-[1.02] transition-transform duration-300">
                <div class="w-16 h-16 mx-auto mb-4 bg-orange-100 rounded-2xl flex items-center justify-center">
                    <span class="text-3xl">🔥</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2 heading-font">Mixed Mode</h3>
                <p class="text-gray-500 text-sm mb-4">ทำข้อสอบ 20 ข้อ · คำถามหลากหลาย</p>
                <a href="{{ route('game.play', 'mixed') }}" 
                   class="btn-game btn-secondary-game w-full">
                    <i class="fas fa-play text-xs"></i> เริ่มเล่น
                </a>
            </div>

            <!-- Fun Mode -->
            <div class="card-game rounded-2xl p-6 text-center hover:scale-[1.02] transition-transform duration-300">
                <div class="w-16 h-16 mx-auto mb-4 bg-green-100 rounded-2xl flex items-center justify-center">
                    <span class="text-3xl">🎉</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2 heading-font">Fun Mode</h3>
                <p class="text-gray-500 text-sm mb-4">เล่นสนุก ๆ 15 ข้อ · ไม่นับคะแนน</p>
                <a href="{{ route('game.play', 'fun') }}" 
                   class="btn-game btn-success-game w-full">
                    <i class="fas fa-play text-xs"></i> เริ่มเล่น
                </a>
            </div>

            <!-- Ranking Mode -->
            <div class="card-game rounded-2xl p-6 text-center hover:scale-[1.02] transition-transform duration-300 relative overflow-hidden">
                <div class="absolute top-3 right-3 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                    PRO
                </div>
                <div class="w-16 h-16 mx-auto mb-4 bg-red-100 rounded-2xl flex items-center justify-center">
                    <span class="text-3xl">🏆</span>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-2 heading-font">Ranking Mode</h3>
                <p class="text-gray-500 text-sm mb-4">แข่งขันจริงจัง 25 ข้อ · เข้าระบบอันดับ</p>
                <a href="{{ route('game.play', 'ranking') }}" 
                   class="btn-game btn-danger-game w-full">
                    <i class="fas fa-play text-xs"></i> เริ่มเล่น
                </a>
            </div>
        </div>

        <!-- Features -->
        <div class="card-game rounded-2xl p-6 mb-8 fade-in-up">
            <h3 class="text-xl font-bold text-gray-800 mb-4 text-center heading-font">
                <i class="fas fa-wand-magic-sparkles text-indigo-500 mr-2"></i>ฟีเจอร์ตัวช่วย
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="text-center p-3 bg-orange-50 rounded-xl">
                    <div class="text-2xl mb-1">💡</div>
                    <p class="text-gray-700 text-sm font-bold">50:50</p>
                    <p class="text-gray-400 text-xs">ตัดตัวเลือก</p>
                </div>
                <div class="text-center p-3 bg-blue-50 rounded-xl">
                    <div class="text-2xl mb-1">👥</div>
                    <p class="text-gray-700 text-sm font-bold">Ask Audience</p>
                    <p class="text-gray-400 text-xs">โหวตผู้ชม</p>
                </div>
                <div class="text-center p-3 bg-green-50 rounded-xl">
                    <div class="text-2xl mb-1">⏰</div>
                    <p class="text-gray-700 text-sm font-bold">Extra Time</p>
                    <p class="text-gray-400 text-xs">เพิ่มเวลา</p>
                </div>
                <div class="text-center p-3 bg-purple-50 rounded-xl">
                    <div class="text-2xl mb-1">🔄</div>
                    <p class="text-gray-700 text-sm font-bold">Skip</p>
                    <p class="text-gray-400 text-xs">ข้ามข้อ</p>
                </div>
            </div>
        </div>

        <!-- Available Subjects -->
        <div class="card-game rounded-2xl p-6 mb-8 fade-in-up">
            <h3 class="text-xl font-bold text-gray-800 mb-4 text-center heading-font">
                <i class="fas fa-book-open text-indigo-500 mr-2"></i>วิชาที่เปิดให้เล่น
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($subjects as $subject)
                    <div class="flex items-center gap-3 p-3 bg-gradient-to-r from-indigo-50 to-purple-50 rounded-xl border border-indigo-100/60">
                        <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-book text-indigo-500"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="font-bold text-gray-800 text-sm truncate">{{ $subject->name }}</h4>
                            <p class="text-gray-500 text-xs">{{ $subject->questions_count }} ข้อสอบ</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Quick Links -->
        <div class="flex flex-wrap justify-center gap-3 mb-6 fade-in-up">
            <a href="{{ route('game.leaderboard') }}" class="btn-game btn-ghost-game">
                <i class="fas fa-trophy"></i> ดูอันดับ
            </a>
            <a href="{{ route('gacha.index') }}" class="btn-game btn-ghost-game">
                <i class="fas fa-gift"></i> กาชาปอง
            </a>
            <a href="{{ route('cards.collection') }}" class="btn-game btn-ghost-game">
                <i class="fas fa-folder-open"></i> คอลเลกชัน
            </a>
            @if(request()->cookie('player_nickname'))
                <a href="{{ route('player.edit-nickname') }}" class="btn-game btn-ghost-game">
                    <i class="fas fa-pen"></i> แก้ไขชื่อ
                </a>
            @endif
            <a href="{{ route('admin.dashboard') }}" class="btn-game btn-ghost-game text-xs opacity-60">
                <i class="fas fa-cog"></i> Admin
            </a>
        </div>

        <!-- Player Info -->
        @if(Cookie::get('player_code'))
            <div class="text-center">
                <p class="text-white/40 text-xs">
                    รหัสผู้เล่น: <span class="font-bold text-white/60">{{ Cookie::get('player_code') }}</span>
                </p>
            </div>
        @endif
    </div>
</div>
@endsection

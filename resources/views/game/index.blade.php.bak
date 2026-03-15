@extends('game.layout')

@section('content')
<div class="min-h-screen flex items-center justify-center p-4">
    <div class="max-w-4xl w-full">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-6xl font-bold text-gray-800 mb-4">
                🐵 Monkey Island Quiz
            </h1>
            <p class="text-xl text-gray-600">
                เว็บไซต์ทำข้อสอบที่สนุกและมีความรู้
            </p>
        </div>

        <!-- Game Modes -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Single Mode -->
            <div class="bg-white rounded-2xl p-6 text-center shadow-lg hover:shadow-xl transition-shadow">
                <div class="text-4xl mb-4">🎯</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Single Mode</h3>
                <p class="text-gray-600 mb-4">ทำข้อสอบ 10 ข้อ<br>เหมาะสำหรับฝึกฝน</p>
                <a href="{{ route('game.play', 'single') }}" 
                   class="inline-block bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105">
                    เริ่มเล่น
                </a>
            </div>

            <!-- Mixed Mode -->
            <div class="bg-white rounded-2xl p-6 text-center shadow-lg hover:shadow-xl transition-shadow">
                <div class="text-4xl mb-4">🔥</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Mixed Mode</h3>
                <p class="text-gray-600 mb-4">ทำข้อสอบ 20 ข้อ<br>คำถามหลากหลาย</p>
                <a href="{{ route('game.play', 'mixed') }}" 
                   class="inline-block bg-orange-500 hover:bg-orange-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105">
                    เริ่มเล่น
                </a>
            </div>

            <!-- Fun Mode -->
            <div class="bg-white rounded-2xl p-6 text-center shadow-lg hover:shadow-xl transition-shadow">
                <div class="text-4xl mb-4">🎉</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Fun Mode</h3>
                <p class="text-gray-600 mb-4">เล่นสนุก ๆ 15 ข้อ<br>ไม่นับคะแนน</p>
                <a href="{{ route('game.play', 'fun') }}" 
                   class="inline-block bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105">
                    เริ่มเล่น
                </a>
            </div>

            <!-- Ranking Mode -->
            <div class="bg-white rounded-2xl p-6 text-center shadow-lg hover:shadow-xl transition-shadow">
                <div class="text-4xl mb-4">🏆</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-3">Ranking Mode</h3>
                <p class="text-gray-600 mb-4">แข่งขันจริงจัง 25 ข้อ<br>เข้าระบบอันดับ</p>
                <a href="{{ route('game.play', 'ranking') }}" 
                   class="inline-block bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105">
                    เริ่มเล่น
                </a>
            </div>
        </div>

        <!-- Features -->
        <div class="bg-white rounded-2xl p-6 mb-8 shadow-lg">
            <h3 class="text-2xl font-bold text-gray-800 mb-4 text-center">🎮 ฟีเจอร์ในเกม</h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center">
                    <div class="text-2xl mb-2">💡</div>
                    <p class="text-gray-700 text-sm">50:50<br><span class="text-gray-500">ตัดตัวเลือก</span></p>
                </div>
                <div class="text-center">
                    <div class="text-2xl mb-2">👥</div>
                    <p class="text-gray-700 text-sm">Ask Audience<br><span class="text-gray-500">โหวตผู้ชม</span></p>
                </div>
                <div class="text-center">
                    <div class="text-2xl mb-2">⏰</div>
                    <p class="text-gray-700 text-sm">Extra Time<br><span class="text-gray-500">เพิ่มเวลา</span></p>
                </div>
                <div class="text-center">
                    <div class="text-2xl mb-2">🔄</div>
                    <p class="text-gray-700 text-sm">Skip Question<br><span class="text-gray-500">ข้ามข้อ</span></p>
                </div>
            </div>
        </div>

        <!-- Card Collection Section -->
        <div class="bg-gradient-to-br from-purple-100 via-pink-50 to-orange-50 rounded-2xl p-6 mb-8 shadow-lg border border-purple-100">
            <h3 class="text-2xl font-bold text-gray-800 mb-2 text-center">🎴 ระบบสะสมการ์ด</h3>
            <p class="text-center text-gray-500 text-sm mb-5">สุ่มการ์ดเทพเจ้าสุดหายาก สะสมให้ครบ!</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="{{ route('gacha.index') }}"
                   class="flex flex-col items-center bg-gradient-to-br from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white font-bold py-5 px-4 rounded-2xl transition duration-300 transform hover:scale-105 shadow-lg">
                    <span class="text-4xl mb-2">🎰</span>
                    <span class="text-lg">กาชาปอง</span>
                    <span class="text-xs opacity-80 mt-1">สุ่มรับการ์ด</span>
                </a>
                <a href="{{ route('cards.index') }}"
                   class="flex flex-col items-center bg-gradient-to-br from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white font-bold py-5 px-4 rounded-2xl transition duration-300 transform hover:scale-105 shadow-lg">
                    <span class="text-4xl mb-2">📚</span>
                    <span class="text-lg">สมุดการ์ด</span>
                    <span class="text-xs opacity-80 mt-1">ดูการ์ดทั้งหมด</span>
                </a>
                <a href="{{ route('cards.collection') }}"
                   class="flex flex-col items-center bg-gradient-to-br from-green-500 to-teal-500 hover:from-green-600 hover:to-teal-600 text-white font-bold py-5 px-4 rounded-2xl transition duration-300 transform hover:scale-105 shadow-lg">
                    <span class="text-4xl mb-2">🗂️</span>
                    <span class="text-lg">คอลเลกชัน</span>
                    <span class="text-xs opacity-80 mt-1">การ์ดของฉัน</span>
                </a>
            </div>
        </div>

        <!-- Available Subjects -->
        <div class="bg-white rounded-2xl p-6 shadow-lg">
            <h3 class="text-2xl font-bold text-gray-800 mb-4 text-center">📚 วิชาที่เปิดให้เล่น</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($subjects as $subject)
                    <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-lg p-4 text-center border border-indigo-100">
                        <h4 class="font-bold text-gray-800 mb-2">{{ $subject->name }}</h4>
                        <p class="text-gray-600 text-sm mb-2">{{ $subject->questions_count }} ข้อสอบ</p>
                        @if($subject->description)
                            <p class="text-gray-500 text-xs">{{ Str::limit($subject->description, 50) }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Footer Actions -->
        <div class="text-center mt-8">
            <a href="{{ route('game.leaderboard') }}" 
               class="inline-block bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105 mr-4">
                🏆 ดูอันดับ
            </a>
            <a href="{{ route('gacha.index') }}" 
               class="inline-block bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105 mr-4">
                🎰 กาชาปอง
            </a>
            <a href="{{ route('admin.dashboard') }}" 
               class="inline-block bg-gray-500 hover:bg-gray-600 text-white font-bold py-3 px-8 rounded-full transition duration-300 transform hover:scale-105">
                👤 Admin
            </a>
        </div>

        <!-- Player Info -->
        @if(Cookie::get('player_code'))
            <div class="text-center mt-6">
                <p class="text-gray-500">
                    ยินดีต้อนรับ ผู้เล่นหมายเลข: <span class="font-bold text-gray-700">{{ Cookie::get('player_code') }}</span>
                </p>
            </div>
        @endif
    </div>
</div>
@endsection

@extends('game.layout')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mb-1.5 heading-font">
                🎰 กาชาปอง
            </h1>
            <p class="text-slate-500 text-sm sm:text-base">สุ่มรับการ์ดเทพเจ้าสุดพิเศษ!</p>
        </div>

        <!-- Navigation -->
        <div class="flex justify-center gap-2 sm:gap-3 mb-8 fade-in-up">
            <a href="{{ route('gacha.index') }}" class="px-4 sm:px-5 py-2 bg-blue-600 text-white rounded-full font-semibold shadow-sm text-sm">
                <span aria-hidden="true" class="inline-block mr-1">🎁</span>สุ่มการ์ด
            </a>
            <a href="{{ route('cards.index') }}" class="px-4 sm:px-5 py-2 bg-white text-slate-600 hover:text-slate-900 border border-slate-200 rounded-full font-semibold shadow-sm transition text-sm">
                <span aria-hidden="true" class="inline-block mr-1">📚</span>สมุดการ์ด
            </a>
            <a href="{{ route('cards.collection') }}" class="px-4 sm:px-5 py-2 bg-white text-slate-600 hover:text-slate-900 border border-slate-200 rounded-full font-semibold shadow-sm transition text-sm">
                <span aria-hidden="true" class="inline-block mr-1">🗂️</span>คอลเลกชัน
            </a>
        </div>

        <!-- Gacha Machine -->
        <div class="card-game rounded-2xl p-6 sm:p-8 mb-8 fade-in-up">
            <!-- Gacha Display Area -->
            <div id="gacha-display" class="relative min-h-[400px] flex items-center justify-center mb-8">
                <!-- Initial State -->
                <div id="gacha-initial" class="text-center">
                    <div class="w-48 h-48 mx-auto mb-6 relative">
                        <div class="absolute inset-0 bg-gradient-to-br from-purple-400 to-pink-500 rounded-full animate-pulse opacity-50"></div>
                        <div class="absolute inset-4 bg-gradient-to-br from-yellow-300 to-orange-400 rounded-full flex items-center justify-center">
                            <span class="text-6xl">🎲</span>
                        </div>
                    </div>
                    <p class="text-xl text-gray-600">กดปุ่มด้านล่างเพื่อสุ่มการ์ด!</p>
                </div>

                <!-- Loading Animation -->
                <div id="gacha-loading" class="text-center hidden">
                    <div class="w-48 h-48 mx-auto mb-6 relative">
                        <div class="absolute inset-0 bg-gradient-to-br from-purple-400 to-pink-500 rounded-full animate-spin"></div>
                        <div class="absolute inset-4 bg-white rounded-full flex items-center justify-center">
                            <span class="text-4xl animate-bounce">✨</span>
                        </div>
                    </div>
                    <p class="text-xl text-gray-600 animate-pulse">กำลังสุ่ม...</p>
                </div>

                <!-- Single Card Result -->
                <div id="gacha-result" class="hidden w-full max-w-md">
                    <div id="card-container" class="relative mx-auto transform hover:scale-105 transition-transform duration-300">
                        <!-- Card will be inserted here -->
                    </div>
                </div>

                <!-- Multiple Cards Result -->
                <div id="gacha-multi-result" class="hidden w-full">
                    <div id="multi-cards-container" class="grid grid-cols-2 md:grid-cols-5 gap-4">
                        <!-- Cards will be inserted here -->
                    </div>
                </div>
            </div>

            <!-- Draw Buttons -->
            <div class="flex flex-col sm:flex-row justify-center gap-4">
                <button onclick="drawSingle()" id="btn-single" data-draw-url="{{ route('gacha.draw.single') }}" class="btn-game btn-primary-game btn-lg">
                    <span aria-hidden="true" class="inline-block mr-1">⭐</span> สุ่ม 1 ครั้ง
                </button>
                <button onclick="drawMultiple()" id="btn-multi" data-draw-url="{{ route('gacha.draw.multiple') }}" class="btn-game bg-gradient-to-r from-purple-500 to-pink-500 text-white btn-lg hover:from-purple-600 hover:to-pink-600">
                    <span aria-hidden="true" class="inline-block mr-1">✨</span> สุ่ม 10 ครั้ง
                </button>
            </div>
        </div>

        <!-- Rarity Info -->
        <div class="card-game rounded-2xl p-6 fade-in-up">
            <h3 class="text-xl font-bold text-gray-800 mb-4 text-center">
                <span aria-hidden="true" class="inline-block mr-1">ℹ️</span>อัตราการดรอป
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach($rarityInfo as $key => $info)
                <div class="text-center p-4 rounded-xl bg-gradient-to-br {{ $info['bg_color'] }} text-white">
                    <div class="text-2xl font-bold">{{ $info['name'] }}</div>
                    <div class="text-lg opacity-90">{{ $info['weight'] }}%</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Card Template -->
<template id="card-template">
    <div class="card-item rounded-2xl overflow-hidden shadow-2xl" data-rarity="">
        <div class="card-glow p-1 bg-gradient-to-br">
            <div class="bg-white rounded-xl overflow-hidden">
                <div class="relative">
                    <img loading="lazy" decoding="async" class="card-image w-full h-48 object-cover" src="" alt="">
                    <div class="absolute top-2 right-2">
                        <span class="card-rarity-badge px-3 py-1 rounded-full text-xs font-bold text-white"></span>
                    </div>
                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-3">
                        <h3 class="card-name text-white font-bold text-lg"></h3>
                    </div>
                </div>
                <div class="p-4">
                    <p class="card-description text-gray-600 text-sm line-clamp-3"></p>
                    <div class="mt-3 flex items-center justify-between">
                        <span class="card-status text-xs font-semibold px-2 py-1 rounded-full"></span>
                        <span class="card-quantity text-xs text-gray-500"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

@endsection

@push('styles')
<style>
    @keyframes card-reveal {
        0% { transform: scale(0) rotateY(180deg); opacity: 0; }
        50% { transform: scale(1.2) rotateY(90deg); opacity: 0.5; }
        100% { transform: scale(1) rotateY(0deg); opacity: 1; }
    }

    @keyframes shine {
        0% { transform: translateX(-100%) rotate(45deg); }
        100% { transform: translateX(100%) rotate(45deg); }
    }

    {{-- legendary-glow keyframe now shared globally via resources/css/animations.css --}}

    .card-reveal {
        animation: card-reveal 0.8s ease-out forwards;
    }

    .card-item[data-rarity="legendary"] {
        animation: legendary-glow 2s ease-in-out infinite;
    }

    .card-item[data-rarity="legendary"]::after {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.3) 50%, transparent 70%);
        animation: shine 3s infinite;
    }

    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .card-mini {
        animation: card-reveal 0.5s ease-out forwards;
    }

    .card-mini:nth-child(1) { animation-delay: 0.1s; }
    .card-mini:nth-child(2) { animation-delay: 0.2s; }
    .card-mini:nth-child(3) { animation-delay: 0.3s; }
    .card-mini:nth-child(4) { animation-delay: 0.4s; }
    .card-mini:nth-child(5) { animation-delay: 0.5s; }
    .card-mini:nth-child(6) { animation-delay: 0.6s; }
    .card-mini:nth-child(7) { animation-delay: 0.7s; }
    .card-mini:nth-child(8) { animation-delay: 0.8s; }
    .card-mini:nth-child(9) { animation-delay: 0.9s; }
    .card-mini:nth-child(10) { animation-delay: 1.0s; }

    /* Rarity card borders */
    .rarity-card-common    { border: 2px solid #9ca3af; box-shadow: 0 4px 20px rgba(156,163,175,0.4); }
    .rarity-card-rare      { border: 2px solid #60a5fa; box-shadow: 0 4px 20px rgba(96,165,250,0.5), 0 0 40px rgba(37,99,235,0.2); }
    .rarity-card-epic      { border: 2px solid #c084fc; box-shadow: 0 4px 20px rgba(192,132,252,0.6), 0 0 40px rgba(147,51,234,0.3); }
    .rarity-card-legendary { border: 2px solid #fbbf24; animation: legendary-glow 2s ease-in-out infinite; }
</style>
@endpush

<script src="{{ asset('js/gacha.js') }}"></script>

@include('cards._card_modal')

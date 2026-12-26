@extends('game.layout')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mb-1.5 heading-font">
                🗂️ คอลเลกชันของฉัน
            </h1>
            <p class="text-slate-500 text-sm sm:text-base">การ์ดที่คุณสะสมได้ทั้งหมด</p>
        </div>

        <!-- Navigation -->
        <div class="flex justify-center gap-2 sm:gap-3 mb-8 fade-in-up">
            <a href="{{ route('gacha.index') }}" class="px-4 sm:px-5 py-2 bg-white text-slate-600 hover:text-slate-900 border border-slate-200 rounded-full font-semibold shadow-sm transition text-sm">
                <span aria-hidden="true" class="inline-block mr-1">🎁</span>สุ่มการ์ด
            </a>
            <a href="{{ route('cards.index') }}" class="px-4 sm:px-5 py-2 bg-white text-slate-600 hover:text-slate-900 border border-slate-200 rounded-full font-semibold shadow-sm transition text-sm">
                <span aria-hidden="true" class="inline-block mr-1">📚</span>สมุดการ์ด
            </a>
            <a href="{{ route('cards.collection') }}" class="px-4 sm:px-5 py-2 bg-blue-600 text-white rounded-full font-semibold shadow-sm text-sm">
                <span aria-hidden="true" class="inline-block mr-1">🗂️</span>คอลเลกชัน
            </a>
        </div>

        <!-- Collection Stats -->
        <div class="card-game rounded-2xl p-6 mb-8 fade-in-up">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center p-4 bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl">
                    <div class="text-3xl font-bold text-blue-600">{{ $stats['owned_unique'] }}/{{ $stats['total_unique'] }}</div>
                    <div class="text-sm text-gray-600">การ์ดที่สะสมได้</div>
                </div>
                <div class="text-center p-4 bg-gradient-to-br from-green-50 to-green-100 rounded-xl">
                    <div class="text-3xl font-bold text-green-600">{{ $stats['completion_rate'] }}%</div>
                    <div class="text-sm text-gray-600">ความคืบหน้า</div>
                </div>
                <div class="text-center p-4 bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl">
                    <div class="text-3xl font-bold text-purple-600">{{ $stats['total_quantity'] }}</div>
                    <div class="text-sm text-gray-600">การ์ดทั้งหมด</div>
                </div>
                <div class="text-center p-4 bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl">
                    <div class="text-3xl font-bold text-orange-600">{{ $player->nickname ?? 'ผู้เล่น' }}</div>
                    <div class="text-sm text-gray-600">ชื่อผู้เล่น</div>
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="mt-6">
                <div class="flex justify-between text-sm text-gray-600 mb-2">
                    <span>ความคืบหน้าในการสะสม</span>
                    <span>{{ $stats['owned_unique'] }}/{{ $stats['total_unique'] }} การ์ด</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-green-400 to-blue-500 rounded-full transition-all duration-500"
                         style="width: {{ $stats['completion_rate'] }}%"></div>
                </div>
            </div>
        </div>

        @if($cards->count() > 0)
        <!-- Owned Cards -->
        <div class="mb-6">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <span aria-hidden="true" class="inline-block mr-1">⭐</span>การ์ดที่มี ({{ $cards->count() }})
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @foreach($cards as $card)
                @php
                    $rarityColors = [
                        'common' => 'from-gray-400 to-gray-600',
                        'rare' => 'from-blue-400 to-blue-600',
                        'epic' => 'from-purple-400 to-purple-600',
                        'legendary' => 'from-yellow-400 to-orange-500',
                    ];
                    $badgeColors = [
                        'common' => 'bg-gray-500',
                        'rare' => 'bg-blue-500',
                        'epic' => 'bg-purple-500',
                        'legendary' => 'bg-gradient-to-r from-yellow-400 to-orange-500',
                    ];
                @endphp
                <div class="card-item cursor-pointer transform hover:scale-105 hover:-translate-y-1 transition-all duration-300"
                     onclick="openCardModal({
                         name: {{ json_encode($card->name) }},
                         description: {{ json_encode($card->description) }},
                         image_url: {{ json_encode($card->image_url) }},
                         rarity: {{ json_encode($card->rarity) }},
                         owned: true,
                         quantity: {{ $card->pivot->quantity }},
                         obtained_at: {{ json_encode(\Carbon\Carbon::parse($card->pivot->first_obtained_at)->diffForHumans()) }}
                     })">
                    <div class="rounded-2xl overflow-hidden shadow-xl rarity-card-{{ $card->rarity }}">
                        <div class="p-1 bg-gradient-to-br {{ $rarityColors[$card->rarity] }}">
                            <div class="bg-white rounded-xl overflow-hidden">
                                <div class="relative">
                                    <img loading="lazy" decoding="async" class="w-full h-40 object-cover" src="{{ $card->image_url }}" alt="{{ $card->name }}">
                                    <div class="absolute top-2 right-2">
                                        <span class="px-2 py-1 rounded-full text-xs font-bold text-white {{ $badgeColors[$card->rarity] }}">
                                            {{ $card->rarity_name }}
                                        </span>
                                    </div>
                                    <div class="absolute top-2 left-2">
                                        <span class="px-2 py-1 rounded-full text-xs font-bold bg-black/50 text-white">
                                            x{{ $card->pivot->quantity }}
                                        </span>
                                    </div>
                                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-3">
                                        <h3 class="text-white font-bold text-sm">{{ $card->name }}</h3>
                                    </div>
                                </div>
                                <div class="p-3">
                                    <p class="text-gray-600 text-xs line-clamp-2">{{ $card->description }}</p>
                                    <div class="mt-2 flex justify-between items-center">
                                        <span class="text-xs text-gray-400">
                                            {{ \Carbon\Carbon::parse($card->pivot->first_obtained_at)->diffForHumans() }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        @php
            $missingCards = $allCards->whereNotIn('id', $cards->pluck('id'));
        @endphp
        
        @if($missingCards->count() > 0)
        <!-- Missing Cards -->
        <div>
            <h2 class="text-2xl font-bold text-gray-800 mb-4">
                <span aria-hidden="true" class="inline-block mr-1">🔒</span>การ์ดที่ยังไม่มี ({{ $missingCards->count() }})
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                @foreach($missingCards as $card)
                @php
                    $rarityColors = [
                        'common' => 'from-gray-400 to-gray-600',
                        'rare' => 'from-blue-400 to-blue-600',
                        'epic' => 'from-purple-400 to-purple-600',
                        'legendary' => 'from-yellow-400 to-orange-500',
                    ];
                @endphp
                <div class="card-item transform hover:scale-105 transition-all duration-300 opacity-50">
                    <div class="rounded-2xl overflow-hidden shadow-xl grayscale">
                        <div class="p-1 bg-gradient-to-br {{ $rarityColors[$card->rarity] }}">
                            <div class="bg-white rounded-xl overflow-hidden">
                                <div class="relative">
                                    <img loading="lazy" decoding="async" class="w-full h-40 object-cover blur-sm" src="{{ $card->image_url }}" alt="???">
                                    <div class="absolute inset-0 flex items-center justify-center">
                                        <span class="text-6xl">❓</span>
                                    </div>
                                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-3">
                                        <h3 class="text-white font-bold text-sm">???</h3>
                                    </div>
                                </div>
                                <div class="p-3">
                                    <p class="text-gray-400 text-xs">สุ่มเพื่อรับการ์ดนี้!</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @else
        <!-- Empty Collection -->
        <div class="card-game rounded-2xl p-12 text-center fade-in-up">
            <div class="text-8xl mb-6">🎴</div>
            <h3 class="text-2xl font-bold text-gray-700 mb-4">ยังไม่มีการ์ดในคอลเลกชัน</h3>
            <p class="text-gray-500 mb-6">ไปสุ่มการ์ดเพื่อเริ่มต้นสะสมกันเลย!</p>
            <a href="{{ route('gacha.index') }}" class="inline-block px-8 py-4 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-2xl font-bold text-lg shadow-lg hover:from-purple-600 hover:to-pink-600 transition">
                <span aria-hidden="true" class="inline-block mr-1">🎁</span>ไปสุ่มการ์ด
            </a>
        </div>
        @endif
    </div>
</div>

@endsection

@include('cards._card_modal')

@push('styles')
<style>
    {{-- .line-clamp-2 and the legendary-glow keyframe now shared globally via
         resources/css/animations.css (were byte-identical here). --}}

    /* Rarity card borders */
    .rarity-card-common    { border: 2px solid #9ca3af; box-shadow: 0 4px 20px rgba(156,163,175,0.3); }
    .rarity-card-rare      { border: 2px solid #60a5fa; box-shadow: 0 4px 20px rgba(96,165,250,0.4); }
    .rarity-card-epic      { border: 2px solid #c084fc; box-shadow: 0 4px 20px rgba(192,132,252,0.5); }
    .rarity-card-legendary { border: 2px solid #fbbf24; box-shadow: 0 4px 20px rgba(251,191,36,0.6), 0 0 40px rgba(249,115,22,0.3); animation: legendary-glow 2s ease-in-out infinite; }
</style>
@endpush

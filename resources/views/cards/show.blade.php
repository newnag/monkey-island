@extends('game.layout')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-2xl mx-auto">
        <!-- Back Button -->
        <div class="mb-6">
            <a href="{{ url()->previous() }}" class="inline-flex items-center text-slate-600 hover:text-slate-900 transition bg-white border border-slate-200 shadow-sm px-4 py-2 rounded-xl">
                <span aria-hidden="true" class="inline-block mr-1">←</span>กลับ
            </a>
        </div>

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

        <!-- Card Display -->
        <div class="rounded-3xl overflow-hidden shadow-2xl {{ !$owned && $player ? 'opacity-75 grayscale' : '' }}"
             @if($card->rarity === 'legendary' && $owned) style="animation: legendary-glow 2s ease-in-out infinite;" @endif>
            <div class="p-2 bg-gradient-to-br {{ $rarityColors[$card->rarity] }}">
                <div class="bg-white rounded-2xl overflow-hidden">
                    <!-- Card Image -->
                    <div class="relative">
                        <img loading="lazy" decoding="async" class="w-full h-80 object-cover" src="{{ $card->image_url }}" alt="{{ $card->name }}">
                        <div class="absolute top-4 right-4">
                            <span class="px-4 py-2 rounded-full text-sm font-bold text-white {{ $badgeColors[$card->rarity] }}">
                                {{ $card->rarity_name }}
                            </span>
                        </div>
                        @if($player)
                        <div class="absolute top-4 left-4">
                            <span class="px-4 py-2 rounded-full text-sm font-bold {{ $owned ? 'bg-green-500 text-white' : 'bg-gray-300 text-gray-600' }}">
                                {{ $owned ? '✓ มีแล้ว' : '❌ ยังไม่มี' }}
                            </span>
                        </div>
                        @endif
                    </div>

                    <!-- Card Info -->
                    <div class="p-6">
                        <h1 class="text-3xl font-bold text-gray-800 mb-4">{{ $card->name }}</h1>
                        <p class="text-gray-600 text-lg leading-relaxed mb-6">{{ $card->description }}</p>

                        <!-- Stats -->
                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-4 text-center">
                                <div class="text-2xl mb-1">
                                    @if($card->rarity === 'legendary')
                                        🌟
                                    @elseif($card->rarity === 'epic')
                                        💜
                                    @elseif($card->rarity === 'rare')
                                        💙
                                    @else
                                        ⚪
                                    @endif
                                </div>
                                <div class="text-sm text-gray-600">ระดับความหายาก</div>
                                <div class="font-bold text-gray-800">{{ $card->rarity_name }}</div>
                            </div>
                            @if($owned)
                            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-4 text-center">
                                <div class="text-2xl mb-1">📦</div>
                                <div class="text-sm text-gray-600">จำนวนที่มี</div>
                                <div class="font-bold text-green-600">x{{ $quantity }}</div>
                            </div>
                            @else
                            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-4 text-center">
                                <div class="text-2xl mb-1">🎲</div>
                                <div class="text-sm text-gray-600">โอกาสดรอป</div>
                                <div class="font-bold text-blue-600">{{ $card->rarity_weight }}%</div>
                            </div>
                            @endif
                        </div>

                        <!-- Actions -->
                        <div class="flex gap-3">
                            <a href="{{ route('gacha.index') }}" class="btn-game flex-1 py-4 rounded-xl font-bold text-center shadow-lg transition-all duration-200">
                                <span aria-hidden="true" class="inline-block mr-1">🎁</span>สุ่มการ์ด
                            </a>
                            <a href="{{ route('cards.index') }}" class="flex-1 py-4 bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white rounded-xl font-bold text-center shadow-lg transition-all duration-200">
                                <span aria-hidden="true" class="inline-block mr-1">📚</span>สมุดการ์ด
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    @keyframes legendary-glow {
        0%, 100% { box-shadow: 0 0 30px rgba(245, 158, 11, 0.5), 0 0 60px rgba(245, 158, 11, 0.3); }
        50% { box-shadow: 0 0 60px rgba(245, 158, 11, 0.8), 0 0 90px rgba(245, 158, 11, 0.5); }
    }
</style>
@endpush

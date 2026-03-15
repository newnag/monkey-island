@extends('game.layout')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <h1 class="text-4xl md:text-5xl font-extrabold text-white mb-3 heading-font drop-shadow-lg">
                📚 สมุดการ์ด
            </h1>
            <p class="text-white/70">รวมการ์ดเทพเจ้าทั้งหมดในระบบ</p>
        </div>

        <!-- Navigation -->
        <div class="flex justify-center gap-2 sm:gap-3 mb-8 fade-in-up">
            <a href="{{ route('gacha.index') }}" class="px-4 sm:px-6 py-2 bg-white/10 text-white/80 rounded-full font-semibold hover:bg-white/20 transition text-sm">
                <i class="fas fa-gift mr-1.5"></i>สุ่มการ์ด
            </a>
            <a href="{{ route('cards.index') }}" class="px-4 sm:px-6 py-2 bg-white/20 backdrop-blur text-white rounded-full font-semibold shadow-lg border border-white/20 text-sm">
                <i class="fas fa-book mr-1.5"></i>สมุดการ์ด
            </a>
            <a href="{{ route('cards.collection') }}" class="px-4 sm:px-6 py-2 bg-white/10 text-white/80 rounded-full font-semibold hover:bg-white/20 transition text-sm">
                <i class="fas fa-folder mr-1.5"></i>คอลเลกชัน
            </a>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-8 fade-in-up">
            <div class="bg-gradient-to-br from-yellow-400 to-orange-500 rounded-2xl p-4 text-white text-center shadow-lg">
                <div class="text-3xl font-bold">{{ $rarityStats['legendary'] }}</div>
                <div class="text-sm opacity-90">ตำนาน</div>
            </div>
            <div class="bg-gradient-to-br from-purple-400 to-purple-600 rounded-2xl p-4 text-white text-center shadow-lg">
                <div class="text-3xl font-bold">{{ $rarityStats['epic'] }}</div>
                <div class="text-sm opacity-90">ยอดเยี่ยม</div>
            </div>
            <div class="bg-gradient-to-br from-blue-400 to-blue-600 rounded-2xl p-4 text-white text-center shadow-lg">
                <div class="text-3xl font-bold">{{ $rarityStats['rare'] }}</div>
                <div class="text-sm opacity-90">หายาก</div>
            </div>
            <div class="bg-gradient-to-br from-gray-400 to-gray-600 rounded-2xl p-4 text-white text-center shadow-lg">
                <div class="text-3xl font-bold">{{ $rarityStats['common'] }}</div>
                <div class="text-sm opacity-90">ธรรมดา</div>
            </div>
        </div>

        <!-- Filter -->
        <div class="card-game rounded-2xl p-4 mb-8 fade-in-up">
            <div class="flex flex-wrap justify-center gap-2">
                <button onclick="filterCards('all')" class="filter-btn active px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="all">
                    ทั้งหมด
                </button>
                <button onclick="filterCards('legendary')" class="filter-btn px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="legendary">
                    🌟 ตำนาน
                </button>
                <button onclick="filterCards('epic')" class="filter-btn px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="epic">
                    💜 ยอดเยี่ยม
                </button>
                <button onclick="filterCards('rare')" class="filter-btn px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="rare">
                    💙 หายาก
                </button>
                <button onclick="filterCards('common')" class="filter-btn px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="common">
                    ⚪ ธรรมดา
                </button>
                @if($player)
                <button onclick="filterCards('owned')" class="filter-btn px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="owned">
                    ✅ มีแล้ว
                </button>
                <button onclick="filterCards('missing')" class="filter-btn px-4 py-2 rounded-full text-sm font-semibold transition" data-filter="missing">
                    ❌ ยังไม่มี
                </button>
                @endif
            </div>
        </div>

        <!-- Cards Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6" id="cards-grid">
            @foreach($cards as $card)
            @php
                $isOwned = in_array($card->id, $ownedCardIds);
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
                 data-rarity="{{ $card->rarity }}"
                 data-owned="{{ $isOwned ? 'true' : 'false' }}"
                 onclick="openCardModal({
                     name: {{ json_encode($card->name) }},
                     description: {{ json_encode($card->description) }},
                     image_url: {{ json_encode($card->image_url) }},
                     rarity: {{ json_encode($card->rarity) }},
                     owned: {{ $isOwned ? 'true' : 'false' }},
                     quantity: 0,
                     obtained_at: null
                 })">
                <div class="rounded-2xl overflow-hidden rarity-card-{{ $card->rarity }} {{ !$isOwned && $player ? 'opacity-50 grayscale' : '' }}">
                    <div class="p-1 bg-gradient-to-br {{ $rarityColors[$card->rarity] }}">
                        <div class="bg-white rounded-xl overflow-hidden">
                            <div class="relative">
                                <img class="w-full h-40 object-cover" src="{{ $card->image_url }}" alt="{{ $card->name }}">
                                <div class="absolute top-2 right-2">
                                    <span class="px-2 py-1 rounded-full text-xs font-bold text-white {{ $badgeColors[$card->rarity] }}">
                                        {{ $card->rarity_name }}
                                    </span>
                                </div>
                                @if($player)
                                <div class="absolute top-2 left-2">
                                    <span class="w-6 h-6 flex items-center justify-center rounded-full text-xs {{ $isOwned ? 'bg-green-500 text-white' : 'bg-gray-300 text-gray-600' }}">
                                        {{ $isOwned ? '✓' : '?' }}
                                    </span>
                                </div>
                                @endif
                                <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-3">
                                    <h3 class="text-white font-bold text-sm">{{ $card->name }}</h3>
                                </div>
                            </div>
                            <div class="p-3">
                                <p class="text-gray-600 text-xs line-clamp-2">{{ $card->description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($cards->isEmpty())
        <div class="text-center py-12">
            <div class="text-6xl mb-4">📭</div>
            <p class="text-gray-500 text-xl">ยังไม่มีการ์ดในระบบ</p>
        </div>
        @endif
    </div>
</div>

@endsection

@include('cards._card_modal')

@push('styles')
<style>
    /* Rarity card borders */
    .rarity-card-common    { border: 2px solid #9ca3af; box-shadow: 0 4px 20px rgba(156,163,175,0.3); }
    .rarity-card-rare      { border: 2px solid #60a5fa; box-shadow: 0 4px 20px rgba(96,165,250,0.4); }
    .rarity-card-epic      { border: 2px solid #c084fc; box-shadow: 0 4px 20px rgba(192,132,252,0.5); }
    .rarity-card-legendary { border: 2px solid #fbbf24; box-shadow: 0 4px 20px rgba(251,191,36,0.6), 0 0 40px rgba(249,115,22,0.3); animation: legendary-glow 2s ease-in-out infinite; }

    @keyframes legendary-glow {
        0%, 100% { box-shadow: 0 0 20px rgba(245,158,11,0.5), 0 0 40px rgba(245,158,11,0.3); }
        50%       { box-shadow: 0 0 40px rgba(245,158,11,0.8), 0 0 60px rgba(245,158,11,0.5); }
    }

    .filter-btn { background: #f3f4f6; color: #374151; }
    .filter-btn:hover { background: #e5e7eb; }
    .filter-btn.active { background: linear-gradient(to right, #8b5cf6, #ec4899); color: white; }

    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>
@endpush

<script>
function filterCards(filter) {
    // Update button states
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.filter === filter) {
            btn.classList.add('active');
        }
    });
    
    // Filter cards
    document.querySelectorAll('.card-item').forEach(card => {
        const rarity = card.dataset.rarity;
        const owned = card.dataset.owned === 'true';
        
        let show = true;
        
        if (filter === 'all') {
            show = true;
        } else if (filter === 'owned') {
            show = owned;
        } else if (filter === 'missing') {
            show = !owned;
        } else {
            show = rarity === filter;
        }
        
        card.style.display = show ? 'block' : 'none';
    });
}
</script>

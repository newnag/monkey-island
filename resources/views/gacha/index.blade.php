@extends('game.layout')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl md:text-5xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-purple-600 via-pink-500 to-orange-400 mb-4">
                🎰 กาชาปอง
            </h1>
            <p class="text-gray-600">สุ่มรับการ์ดเทพเจ้าสุดพิเศษ!</p>
        </div>

        <!-- Navigation -->
        <div class="flex justify-center gap-4 mb-8">
            <a href="{{ route('gacha.index') }}" class="px-6 py-2 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-full font-semibold shadow-lg">
                <i class="fas fa-gift mr-2"></i>สุ่มการ์ด
            </a>
            <a href="{{ route('cards.index') }}" class="px-6 py-2 bg-white text-gray-700 rounded-full font-semibold shadow hover:bg-gray-50 transition">
                <i class="fas fa-book mr-2"></i>สมุดการ์ด
            </a>
            <a href="{{ route('cards.collection') }}" class="px-6 py-2 bg-white text-gray-700 rounded-full font-semibold shadow hover:bg-gray-50 transition">
                <i class="fas fa-folder mr-2"></i>คอลเลกชัน
            </a>
        </div>

        <!-- Gacha Machine -->
        <div class="bg-white rounded-3xl shadow-2xl p-8 mb-8">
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
                <button onclick="drawSingle()" id="btn-single" class="px-8 py-4 bg-gradient-to-r from-blue-500 to-cyan-500 hover:from-blue-600 hover:to-cyan-600 text-white rounded-2xl font-bold text-lg shadow-lg transform hover:scale-105 transition-all duration-300">
                    <i class="fas fa-star mr-2"></i>สุ่ม 1 ครั้ง
                </button>
                <button onclick="drawMultiple()" id="btn-multi" class="px-8 py-4 bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white rounded-2xl font-bold text-lg shadow-lg transform hover:scale-105 transition-all duration-300">
                    <i class="fas fa-stars mr-2"></i>สุ่ม 10 ครั้ง
                </button>
            </div>
        </div>

        <!-- Rarity Info -->
        <div class="bg-white rounded-3xl shadow-xl p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4 text-center">
                <i class="fas fa-info-circle mr-2 text-blue-500"></i>อัตราการดรอป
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
                    <img class="card-image w-full h-48 object-cover" src="" alt="">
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
    
    @keyframes legendary-glow {
        0%, 100% { box-shadow: 0 0 20px rgba(245, 158, 11, 0.5), 0 0 40px rgba(245, 158, 11, 0.3); }
        50% { box-shadow: 0 0 40px rgba(245, 158, 11, 0.8), 0 0 60px rgba(245, 158, 11, 0.5); }
    }
    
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

<script>
const rarityColors = {
    common: { bg: 'from-gray-400 to-gray-600', badge: 'bg-gray-500' },
    rare: { bg: 'from-blue-400 to-blue-600', badge: 'bg-blue-500' },
    epic: { bg: 'from-purple-400 to-purple-600', badge: 'bg-purple-500' },
    legendary: { bg: 'from-yellow-400 to-orange-500', badge: 'bg-gradient-to-r from-yellow-400 to-orange-500' }
};

function showLoading() {
    document.getElementById('gacha-initial').classList.add('hidden');
    document.getElementById('gacha-result').classList.add('hidden');
    document.getElementById('gacha-multi-result').classList.add('hidden');
    document.getElementById('gacha-loading').classList.remove('hidden');
    document.getElementById('btn-single').disabled = true;
    document.getElementById('btn-multi').disabled = true;
}

function hideLoading() {
    document.getElementById('gacha-loading').classList.add('hidden');
    document.getElementById('btn-single').disabled = false;
    document.getElementById('btn-multi').disabled = false;
}

function createCardElement(cardData, isNew, quantity, isMini = false) {
    const colors = rarityColors[cardData.rarity] || rarityColors.common;
    const modalPayload = JSON.stringify({
        name: cardData.name,
        description: cardData.description,
        image_url: cardData.image_url,
        rarity: cardData.rarity,
        rarity_name: cardData.rarity_name,
        owned: true,
        quantity: quantity,
        obtained_at: null
    }).replace(/'/g, '&#39;');

    const html = `
        <div class="card-item cursor-pointer ${isMini ? 'card-mini opacity-0' : 'card-reveal'} rarity-card-${cardData.rarity} rounded-2xl overflow-hidden relative"
             onclick='openCardModal(${modalPayload})'>
            <div class="p-1 bg-gradient-to-br ${colors.bg}">
                <div class="bg-white rounded-xl overflow-hidden">
                    <div class="relative">
                        <img class="w-full ${isMini ? 'h-32' : 'h-48'} object-cover" src="${cardData.image_url}" alt="${cardData.name}">
                        <div class="absolute top-2 right-2">
                            <span class="px-2 py-1 rounded-full text-xs font-bold text-white ${colors.badge}">
                                ${cardData.rarity_name}
                            </span>
                        </div>
                        <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/70 to-transparent p-3">
                            <h3 class="text-white font-bold ${isMini ? 'text-sm' : 'text-lg'}">${cardData.name}</h3>
                        </div>
                    </div>
                    ${!isMini ? `
                    <div class="p-4">
                        <p class="text-gray-600 text-sm line-clamp-3">${cardData.description}</p>
                        <div class="mt-3 flex items-center justify-between">
                            <span class="${isNew ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700'} text-xs font-semibold px-2 py-1 rounded-full">
                                ${isNew ? '🌟 ใหม่!' : '🔄 ซ้ำ'}
                            </span>
                            <span class="text-xs text-gray-500">x${quantity}</span>
                        </div>
                    </div>
                    ` : `
                    <div class="p-2">
                        <div class="flex items-center justify-between">
                            <span class="${isNew ? 'text-green-600' : 'text-blue-600'} text-xs font-semibold">
                                ${isNew ? '🌟' : '🔄'}
                            </span>
                            <span class="text-xs text-gray-500">x${quantity}</span>
                        </div>
                    </div>
                    `}
                </div>
            </div>
        </div>
    `;

    return html;
}

async function drawSingle() {
    showLoading();
    
    try {
        const response = await fetch('{{ route("gacha.draw.single") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });
        
        const data = await response.json();
        
        setTimeout(() => {
            hideLoading();
            
            if (data.success) {
                document.getElementById('card-container').innerHTML = createCardElement(data.card, data.is_new, data.quantity);
                document.getElementById('gacha-result').classList.remove('hidden');
            } else {
                alert(data.message || 'เกิดข้อผิดพลาด');
                document.getElementById('gacha-initial').classList.remove('hidden');
            }
        }, 1500);
    } catch (error) {
        hideLoading();
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        document.getElementById('gacha-initial').classList.remove('hidden');
    }
}

async function drawMultiple() {
    showLoading();
    
    try {
        const response = await fetch('{{ route("gacha.draw.multiple") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ count: 10 })
        });
        
        const data = await response.json();
        
        setTimeout(() => {
            hideLoading();
            
            if (data.success) {
                const container = document.getElementById('multi-cards-container');
                container.innerHTML = data.results.map(result => 
                    createCardElement(result.card, result.is_new, result.quantity, true)
                ).join('');
                document.getElementById('gacha-multi-result').classList.remove('hidden');
                
                // Trigger animation
                setTimeout(() => {
                    container.querySelectorAll('.card-mini').forEach(card => {
                        card.classList.remove('opacity-0');
                    });
                }, 100);
            } else {
                alert(data.message || 'เกิดข้อผิดพลาด');
                document.getElementById('gacha-initial').classList.remove('hidden');
            }
        }, 2000);
    } catch (error) {
        hideLoading();
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        document.getElementById('gacha-initial').classList.remove('hidden');
    }
}
</script>

@include('cards._card_modal')

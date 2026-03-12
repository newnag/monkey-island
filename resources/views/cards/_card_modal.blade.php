{{-- Card Detail Modal - Include this in any page that needs card preview --}}

<!-- Card Modal Overlay -->
<div id="card-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <!-- Backdrop -->
    <div id="modal-backdrop" class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeCardModal()"></div>

    <!-- Modal Content -->
    <div id="modal-content" class="relative z-10 w-full max-w-sm transform transition-all duration-300 scale-95 opacity-0">
        <!-- Card Wrapper with rarity border -->
        <div id="modal-card-wrapper" class="rounded-3xl p-[3px] shadow-2xl">
            <div class="bg-gray-900 rounded-3xl overflow-hidden">

                <!-- Shine overlay for epic/legendary -->
                <div id="modal-shine" class="absolute inset-0 pointer-events-none rounded-3xl overflow-hidden hidden">
                    <div class="shine-beam"></div>
                </div>

                <!-- Image Section -->
                <div class="relative">
                    <img id="modal-image" src="" alt="" class="w-full h-72 object-cover">

                    <!-- Rarity Badge -->
                    <div class="absolute top-4 right-4">
                        <span id="modal-rarity-badge" class="px-4 py-1.5 rounded-full text-sm font-bold text-white shadow-lg backdrop-blur-sm"></span>
                    </div>

                    <!-- Close Button -->
                    <button onclick="closeCardModal()" class="absolute top-4 left-4 w-9 h-9 flex items-center justify-center bg-black/50 hover:bg-black/70 text-white rounded-full transition text-lg">
                        ✕
                    </button>

                    <!-- Owned badge -->
                    <div id="modal-owned-badge" class="absolute bottom-4 right-4 hidden">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-500 text-white shadow">✓ มีแล้ว</span>
                    </div>

                    <!-- Quantity badge -->
                    <div id="modal-quantity-badge" class="absolute bottom-4 left-4 hidden">
                        <span id="modal-quantity-text" class="px-3 py-1 rounded-full text-xs font-bold bg-black/60 text-white shadow backdrop-blur-sm"></span>
                    </div>

                    <!-- Gradient overlay bottom -->
                    <div id="modal-gradient" class="absolute bottom-0 left-0 right-0 h-24 pointer-events-none"></div>
                </div>

                <!-- Info Section -->
                <div class="p-5">
                    <!-- Stars for rarity -->
                    <div id="modal-stars" class="flex gap-1 mb-3"></div>

                    <h2 id="modal-name" class="text-2xl font-bold text-white mb-2"></h2>
                    <p id="modal-description" class="text-gray-300 text-sm leading-relaxed mb-4"></p>

                    <!-- Stats row -->
                    <div class="flex gap-3">
                        <div class="flex-1 bg-white/10 rounded-xl p-3 text-center">
                            <div id="modal-rarity-icon" class="text-2xl mb-1"></div>
                            <div id="modal-rarity-label" class="text-xs text-gray-400">ระดับ</div>
                            <div id="modal-rarity-name" class="text-sm font-bold text-white"></div>
                        </div>
                        <div class="flex-1 bg-white/10 rounded-xl p-3 text-center">
                            <div class="text-2xl mb-1">🎲</div>
                            <div class="text-xs text-gray-400">โอกาส</div>
                            <div id="modal-drop-rate" class="text-sm font-bold text-white"></div>
                        </div>
                        <div id="modal-obtained-box" class="flex-1 bg-white/10 rounded-xl p-3 text-center hidden">
                            <div class="text-2xl mb-1">📅</div>
                            <div class="text-xs text-gray-400">ได้รับ</div>
                            <div id="modal-obtained-at" class="text-xs font-bold text-white leading-tight"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Rarity border gradients */
    .rarity-border-common    { background: linear-gradient(135deg, #9ca3af, #6b7280, #9ca3af); }
    .rarity-border-rare      { background: linear-gradient(135deg, #60a5fa, #2563eb, #60a5fa); }
    .rarity-border-epic      { background: linear-gradient(135deg, #c084fc, #9333ea, #c084fc); }
    .rarity-border-legendary { background: linear-gradient(135deg, #fbbf24, #f97316, #facc15, #f97316, #fbbf24); background-size: 300% 300%; animation: legendary-border 3s ease infinite; }

    @keyframes legendary-border {
        0%   { background-position: 0%   50%; }
        50%  { background-position: 100% 50%; }
        100% { background-position: 0%   50%; }
    }

    /* Glow shadows per rarity */
    .rarity-glow-common    { box-shadow: 0 0 30px rgba(156,163,175,0.4), 0 25px 50px rgba(0,0,0,0.6); }
    .rarity-glow-rare      { box-shadow: 0 0 30px rgba(96,165,250,0.5), 0 0 60px rgba(37,99,235,0.3), 0 25px 50px rgba(0,0,0,0.6); }
    .rarity-glow-epic      { box-shadow: 0 0 30px rgba(192,132,252,0.6), 0 0 60px rgba(147,51,234,0.4), 0 25px 50px rgba(0,0,0,0.6); }
    .rarity-glow-legendary { box-shadow: 0 0 40px rgba(251,191,36,0.7), 0 0 80px rgba(249,115,22,0.5), 0 25px 50px rgba(0,0,0,0.6); }

    /* Shine beam for epic/legendary */
    .shine-beam {
        position: absolute;
        top: -50%;
        left: -60%;
        width: 40%;
        height: 200%;
        background: linear-gradient(to right, transparent, rgba(255,255,255,0.15), transparent);
        transform: rotate(25deg);
        animation: shine-move 4s ease-in-out infinite;
    }

    @keyframes shine-move {
        0%   { left: -60%; }
        40%  { left: 120%; }
        100% { left: 120%; }
    }

    /* Modal open animation */
    #card-modal.modal-open { display: flex !important; }
    #modal-content.modal-visible { transform: scale(1) !important; opacity: 1 !important; }

    /* Stars */
    .star-common    { color: #9ca3af; }
    .star-rare      { color: #60a5fa; }
    .star-epic      { color: #c084fc; filter: drop-shadow(0 0 4px #a855f7); }
    .star-legendary { color: #fbbf24; filter: drop-shadow(0 0 6px #f59e0b); animation: star-pulse 1.5s ease-in-out infinite; }

    @keyframes star-pulse {
        0%, 100% { filter: drop-shadow(0 0 4px #f59e0b); }
        50%       { filter: drop-shadow(0 0 12px #fbbf24); }
    }
</style>

<script>
const rarityConfig = {
    common:    { icon: '⚪', name: 'ธรรมดา',   stars: 1, rate: '60%', gradient: 'from-gray-700 to-gray-900', badge: 'bg-gray-500' },
    rare:      { icon: '💙', name: 'หายาก',    stars: 2, rate: '25%', gradient: 'from-blue-900 to-gray-900',   badge: 'bg-blue-500' },
    epic:      { icon: '💜', name: 'ยอดเยี่ยม', stars: 3, rate: '12%', gradient: 'from-purple-900 to-gray-900', badge: 'bg-purple-500' },
    legendary: { icon: '🌟', name: 'ตำนาน',    stars: 4, rate: '3%',  gradient: 'from-yellow-900 to-orange-900', badge: 'bg-gradient-to-r from-yellow-400 to-orange-500' },
};

function openCardModal(data) {
    const modal    = document.getElementById('card-modal');
    const content  = document.getElementById('modal-content');
    const wrapper  = document.getElementById('modal-card-wrapper');
    const cfg      = rarityConfig[data.rarity] || rarityConfig.common;

    // Image & text
    document.getElementById('modal-image').src              = data.image_url;
    document.getElementById('modal-image').alt              = data.name;
    document.getElementById('modal-name').textContent       = data.name;
    document.getElementById('modal-description').textContent = data.description;
    document.getElementById('modal-rarity-icon').textContent = cfg.icon;
    document.getElementById('modal-rarity-name').textContent = cfg.name;
    document.getElementById('modal-drop-rate').textContent   = cfg.rate;

    // Badge
    const badge = document.getElementById('modal-rarity-badge');
    badge.textContent = cfg.name;
    badge.className   = 'px-4 py-1.5 rounded-full text-sm font-bold text-white shadow-lg backdrop-blur-sm ' + cfg.badge;

    // Stars
    const starsEl = document.getElementById('modal-stars');
    starsEl.innerHTML = '';
    for (let i = 0; i < cfg.stars; i++) {
        const s = document.createElement('span');
        s.className = 'text-xl star-' + data.rarity;
        s.textContent = '★';
        starsEl.appendChild(s);
    }

    // Rarity border & glow
    wrapper.className = 'rounded-3xl p-[3px] shadow-2xl rarity-border-' + data.rarity + ' rarity-glow-' + data.rarity;

    // Image gradient overlay
    const gradients = {
        common:    'from-gray-900/60 to-transparent',
        rare:      'from-blue-900/60 to-transparent',
        epic:      'from-purple-900/60 to-transparent',
        legendary: 'from-orange-900/60 to-transparent',
    };
    document.getElementById('modal-gradient').className =
        'absolute bottom-0 left-0 right-0 h-24 pointer-events-none bg-gradient-to-t ' + (gradients[data.rarity] || gradients.common);

    // Shine effect
    const shine = document.getElementById('modal-shine');
    if (data.rarity === 'epic' || data.rarity === 'legendary') {
        shine.classList.remove('hidden');
    } else {
        shine.classList.add('hidden');
    }

    // Owned / quantity
    const ownedBadge = document.getElementById('modal-owned-badge');
    const qtyBadge   = document.getElementById('modal-quantity-badge');
    const qtyText    = document.getElementById('modal-quantity-text');
    if (data.owned) {
        ownedBadge.classList.remove('hidden');
    } else {
        ownedBadge.classList.add('hidden');
    }
    if (data.quantity > 0) {
        qtyBadge.classList.remove('hidden');
        qtyText.textContent = 'x' + data.quantity;
    } else {
        qtyBadge.classList.add('hidden');
    }

    // Obtained date
    const obtainedBox = document.getElementById('modal-obtained-box');
    const obtainedAt  = document.getElementById('modal-obtained-at');
    if (data.obtained_at) {
        obtainedBox.classList.remove('hidden');
        obtainedAt.textContent = data.obtained_at;
    } else {
        obtainedBox.classList.add('hidden');
    }

    // Show
    modal.classList.remove('hidden');
    modal.classList.add('modal-open');
    document.body.style.overflow = 'hidden';

    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            content.classList.add('modal-visible');
        });
    });
}

function closeCardModal() {
    const modal   = document.getElementById('card-modal');
    const content = document.getElementById('modal-content');
    content.classList.remove('modal-visible');
    setTimeout(() => {
        modal.classList.add('hidden');
        modal.classList.remove('modal-open');
        document.body.style.overflow = '';
    }, 250);
}

// Close on Escape key
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeCardModal();
});
</script>

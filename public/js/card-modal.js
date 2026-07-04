// Card detail modal — Alpine-free vanilla JS, extracted (T4.7) from the
// inline <script> in resources/views/cards/_card_modal.blade.php.
//
// Loaded as a classic (non-module) script wherever the partial is included
// (gacha/index, cards/index, cards/collection), so `openCardModal`/
// `closeCardModal` stay available as globals for the inline `onclick="..."`
// handlers rendered by those pages (e.g. cards/index.blade.php's
// `onclick="openCardModal({...})"`).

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

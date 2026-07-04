// Gacha draw page — extracted (T4.7) from the inline <script> in
// resources/views/gacha/index.blade.php.
//
// The draw endpoint URLs can't be hardcoded in a static asset (they come
// from Laravel's route() helper), so they're read from `data-draw-url`
// attributes on the #btn-single / #btn-multi buttons instead (set via Blade
// in the view) rather than baked into this file.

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
        const url = document.getElementById('btn-single').dataset.drawUrl;
        const response = await fetch(url, {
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
        const url = document.getElementById('btn-multi').dataset.drawUrl;
        const response = await fetch(url, {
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

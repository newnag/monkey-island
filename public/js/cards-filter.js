// Card book filter buttons — extracted (T4.7) from the inline <script> in
// resources/views/cards/index.blade.php.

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

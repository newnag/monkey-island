// Subject-selection page ("choose a subject, then start the game") —
// extracted (T4.7) from the inline <script> in resources/views/game/play.blade.php.
//
// The start-game endpoint URL comes from Laravel's route() helper, so it's
// read from the form's `data-start-url` attribute (set via Blade) instead of
// being hardcoded here.

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('start-game-form');
    const startButton = document.getElementById('start-button');
    const subjectCards = document.querySelectorAll('.subject-card');
    const radioButtons = document.querySelectorAll('input[name="subject_id"]');

    subjectCards.forEach(card => {
        card.addEventListener('click', function () {
            const radio = this.parentElement.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                updateSelection();
            }
        });
    });

    radioButtons.forEach(radio => {
        radio.addEventListener('change', updateSelection);
    });

    function updateSelection() {
        subjectCards.forEach(card => {
            card.classList.remove('border-indigo-500', 'bg-indigo-50', 'shadow-lg');
            card.classList.add('border-gray-200', 'bg-gray-50');
        });

        const selectedRadio = document.querySelector('input[name="subject_id"]:checked');
        if (selectedRadio) {
            const selectedCard = selectedRadio.parentElement.querySelector('.subject-card');
            selectedCard.classList.remove('border-gray-200', 'bg-gray-50');
            selectedCard.classList.add('border-indigo-500', 'bg-indigo-50', 'shadow-lg');
            startButton.disabled = false;
        } else {
            startButton.disabled = true;
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const formData = new FormData(form);
        startButton.disabled = true;
        startButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังเริ่มเกม...';

        fetch(form.dataset.startUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    alert('เกิดข้อผิดพลาด: ' + (data.message || 'ไม่สามารถเริ่มเกมได้'));
                    startButton.disabled = false;
                    startButton.innerHTML = '<i class="fas fa-rocket"></i> เริ่มเกม';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
                startButton.disabled = false;
                startButton.innerHTML = '<i class="fas fa-rocket"></i> เริ่มเกม';
            });
    });
});

// Nickname setup form — extracted (T4.7) from the inline <script> in
// resources/views/player/nickname-setup.blade.php. No server-rendered data
// is needed here, so this file is a straight lift of the original logic.

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('nickname-form');
    const submitBtn = document.getElementById('submit-btn');
    const nicknameInput = document.getElementById('nickname');
    const charCount = document.getElementById('char-count');

    nicknameInput.focus();

    nicknameInput.addEventListener('input', function () {
        const length = this.value.length;
        charCount.textContent = length;

        if (length > 0 && length <= 20) {
            submitBtn.disabled = false;
            charCount.className = 'text-indigo-500 font-semibold';
        } else {
            submitBtn.disabled = true;
            charCount.className = length > 20 ? 'text-red-500 font-semibold' : '';
        }
    });

    form.addEventListener('submit', function (e) {
        const nickname = nicknameInput.value.trim();

        if (!nickname || nickname.length > 20) {
            e.preventDefault();
            alert('กรุณาใส่ชื่อเล่นที่ถูกต้อง (1-20 ตัวอักษร)');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    });
});

// Edit-nickname form — extracted (T4.7) from the inline <script> in
// resources/views/player/edit-nickname.blade.php.
//
// The player's current nickname is server-rendered data, so it's read from
// the form's `data-original-nickname` attribute (set via Blade) instead of
// being interpolated directly into this file.

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('nickname-form');
    const submitBtn = document.getElementById('submit-btn');
    const nicknameInput = document.getElementById('nickname');
    const charCount = document.getElementById('char-count');
    const originalNickname = form.dataset.originalNickname;

    nicknameInput.focus();
    nicknameInput.select();
    charCount.textContent = nicknameInput.value.length;

    nicknameInput.addEventListener('input', function () {
        const length = this.value.length;
        const newNickname = this.value.trim();
        charCount.textContent = length;

        if (length > 0 && length <= 20 && newNickname !== originalNickname) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> บันทึก';
        } else if (newNickname === originalNickname) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-check"></i> ไม่มีการเปลี่ยนแปลง';
        } else {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> บันทึก';
        }

        charCount.className = length > 20 ? 'text-red-500 font-semibold' : (length > 0 ? 'text-indigo-500 font-semibold' : '');
    });

    form.addEventListener('submit', function (e) {
        const nickname = nicknameInput.value.trim();

        if (!nickname || nickname.length > 20) {
            e.preventDefault();
            alert('กรุณาใส่ชื่อเล่นที่ถูกต้อง (1-20 ตัวอักษร)');
            return;
        }

        if (nickname === originalNickname) {
            e.preventDefault();
            alert('ชื่อเล่นใหม่ต้องแตกต่างจากชื่อเดิม');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
    });

    nicknameInput.dispatchEvent(new Event('input'));
});

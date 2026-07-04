// Admin — question edit form. Extracted (T4.7) from the inline <script> in
// resources/views/admin/questions/edit.blade.php. Straight lift; no
// server-rendered data is referenced inside this script.

$(document).ready(function() {

    // Character counter
    function updateCharCount() {
        const count = $('#question_text').val().length;
        $('#char-count').text(count);

        const charBadge = $('.char-badge');
        charBadge.removeClass('text-warning text-danger');

        if (count > 500) {
            charBadge.addClass('text-danger');
        } else if (count > 300) {
            charBadge.addClass('text-warning');
        }
    }

    $('#question_text').on('input', updateCharCount);
    updateCharCount();

    // Image upload with preview
    $('#imageUploadArea').click(function() {
        $('#image').click();
    });

    $('#image').on('change', function() {
        const file = this.files[0];
        if (file) {
            // File size validation
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire({
                    icon: 'error',
                    title: 'ไฟล์ใหญ่เกินไป',
                    text: 'กรุณาเลือกไฟล์ที่มีขนาดไม่เกิน 2MB',
                    confirmButtonText: 'ตกลง'
                });
                $(this).val('');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                // Remove existing preview
                $('.image-preview').remove();

                // Create enhanced preview
                const preview = $(`
                    <div class="image-preview mt-4 text-center" style="display: none;">
                        <div class="info-badge mb-3">
                            <i class="fas fa-check-circle"></i>
                            ตัวอย่างรูปภาพใหม่
                        </div>
                        <div class="current-image-wrapper">
                            <img src="${e.target.result}" alt="Preview" class="current-image">
                        </div>
                        <p class="text-success mt-3 mb-0">
                            <i class="fas fa-info-circle mr-1"></i>รูปภาพจะถูกอัปเดตเมื่อบันทึก
                        </p>
                    </div>
                `);

                $('#imageUploadArea').after(preview);
                preview.fadeIn(500);
            };
            reader.readAsDataURL(file);

            // Update upload area
            $('#imageUploadArea').find('h4').html('<i class="fas fa-check-circle mr-2"></i>รูปภาพใหม่ถูกเลือกแล้ว!');
            $('#imageUploadArea').addClass('border-success');
            $('#imageUploadArea .upload-icon').html('<i class="fas fa-check-circle"></i>').addClass('text-success');
        }
    });

    // Dynamic correct answer options with enhanced UI
    function updateCorrectAnswerOptions() {
        const correctAnswerSelect = $('#correct_answer');
        const currentValue = correctAnswerSelect.val();

        // Clear existing options except first
        correctAnswerSelect.find('option:not(:first)').remove();

        // Add options based on filled inputs
        ['A', 'B', 'C', 'D'].forEach((letter) => {
            const optionInput = $(`#option_${letter.toLowerCase()}`);
            const optionText = optionInput.val().trim();

            if (optionText) {
                const optionValue = `option_${letter.toLowerCase()}`;
                const selected = currentValue === optionValue ? 'selected' : '';
                const previewText = optionText.length > 45 ? optionText.substr(0, 45) + '...' : optionText;

                correctAnswerSelect.append(`
                    <option value="${optionValue}" ${selected}>
                        ${letter}: ${previewText}
                    </option>
                `);
            }
        });

        updateOptionVisuals();
    }

    // Enhanced visual indicators
    function updateOptionVisuals() {
        const correctAnswer = $('#correct_answer').val();

        // Reset all options
        $('.option-field').removeClass('correct-answer');
        $('.option-badge').css('background', 'var(--primary-gradient)');

        // Highlight correct answer
        if (correctAnswer) {
            $(`#${correctAnswer}`).addClass('correct-answer');

            // Update preview with animation
            const correctText = $(`#${correctAnswer}`).val() || 'เลือกคำตอบที่ถูกต้อง';
            const letter = correctAnswer.replace('option_', '').toUpperCase();

            $('#correct-preview span').html(`
                <strong>${letter}:</strong> ${correctText.substr(0, 35)}${correctText.length > 35 ? '...' : ''}
            `);

            // Add success animation to preview
            $('#correct-preview').addClass('animate__animated animate__pulse');
            setTimeout(() => {
                $('#correct-preview').removeClass('animate__animated animate__pulse');
            }, 1000);
        } else {
            $('#correct-preview span').html('<i class="fas fa-question-circle mr-2"></i>เลือกคำตอบที่ถูกต้อง');
        }
    }

    // Event handlers
    $('[id^="option_"]').on('input', updateCorrectAnswerOptions);
    $('#correct_answer').on('change', updateOptionVisuals);

    // Initial setup
    updateCorrectAnswerOptions();

    // Enhanced form validation with SweetAlert2
    $('#questionForm').on('submit', function(e) {
        e.preventDefault();

        let isValid = true;
        let errorMessage = '';

        // Validation checks
        const filledOptions = $('[id^="option_"]').filter(function() {
            return $(this).val().trim() !== '';
        }).length;

        if (filledOptions < 2) {
            isValid = false;
            errorMessage = 'กรุณากรอกตัวเลือกอย่างน้อย 2 ตัวเลือก';
        }

        const correctAnswer = $('#correct_answer').val();
        if (!correctAnswer) {
            isValid = false;
            errorMessage = 'กรุณาเลือกคำตอบที่ถูกต้อง';
        }

        if (correctAnswer && !$(`#${correctAnswer}`).val().trim()) {
            isValid = false;
            errorMessage = 'คำตอบที่ถูกต้องต้องมีข้อความ';
        }

        if ($('#question_text').val().trim().length < 10) {
            isValid = false;
            errorMessage = 'คำถามต้องมีความยาวอย่างน้อย 10 ตัวอักษร';
        }

        if (!isValid) {
            Swal.fire({
                icon: 'error',
                title: '❌ ข้อมูลไม่ครบถ้วน',
                text: errorMessage,
                confirmButtonText: 'ตกลง แก้ไขเลย!',
                confirmButtonColor: '#667eea',
                showClass: {
                    popup: 'animate__animated animate__shakeX'
                }
            });
            return false;
        }

        // Show confirmation before submit
        Swal.fire({
            title: '🚀 พร้อมอัปเดตแล้วใช่หรือไม่?',
            text: 'คุณต้องการบันทึกการเปลี่ยนแปลงนี้หรือไม่?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#667eea',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '✅ ใช่ บันทึกเลย!',
            cancelButtonText: '❌ ยกเลิก',
            showClass: {
                popup: 'animate__animated animate__bounceIn'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                const submitBtn = $('#questionForm button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.addClass('btn-loading').prop('disabled', true);

                // Show loading alert
                Swal.fire({
                    title: '💾 กำลังบันทึก...',
                    text: 'กรุณารอสักครู่',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    willOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Submit form
                this.submit();
            }
        });
    });

    // Keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl + S to save
        if (e.ctrlKey && e.which === 83) {
            e.preventDefault();
            $('#questionForm').submit();
        }

        // Ctrl + Enter to save
        if (e.ctrlKey && e.which === 13) {
            e.preventDefault();
            $('#questionForm').submit();
        }
    });

    // Auto-save notification (optional)
    let autoSaveTimer;
    let hasChanges = false;

    $('#questionForm input, #questionForm textarea, #questionForm select').on('input change', function() {
        hasChanges = true;
        clearTimeout(autoSaveTimer);

        // Show unsaved changes indicator
        if (!$('.unsaved-indicator').length) {
            $('.header-title').append(' <span class="unsaved-indicator text-warning">● ยังไม่บันทึก</span>');
        }
    });

    // Warn before leaving with unsaved changes
    $(window).on('beforeunload', function(e) {
        if (hasChanges) {
            const message = 'คุณมีการเปลี่ยนแปลงที่ยังไม่ได้บันทึก ต้องการออกจากหน้านี้หรือไม่?';
            e.returnValue = message;
            return message;
        }
    });

    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();

    // Add loading states to buttons
    $('.btn').on('click', function() {
        if (!$(this).hasClass('btn-loading') && $(this).attr('type') !== 'submit') {
            const btn = $(this);
            btn.append(' <i class="fas fa-spinner fa-spin ml-2"></i>');
        }
    });
});

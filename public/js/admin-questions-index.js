// Admin — question list (DataTable + import modal + delete confirm).
// Extracted (T4.7) from the inline <script> in
// resources/views/admin/questions/index.blade.php. Straight lift; no
// server-rendered data is referenced inside this script.

$(document).ready(function() {
    // Initialize DataTable
    var table = $('#questions-table').DataTable({
        responsive: true,
        language: {
            "decimal": "",
            "emptyTable": "ไม่มีข้อมูลในตาราง",
            "info": "แสดง _START_ ถึง _END_ จาก _TOTAL_ รายการ",
            "infoEmpty": "แสดง 0 ถึง 0 จาก 0 รายการ",
            "infoFiltered": "(กรองจากทั้งหมด _MAX_ รายการ)",
            "infoPostFix": "",
            "thousands": ",",
            "lengthMenu": "แสดง _MENU_ รายการ",
            "loadingRecords": "กำลังโหลด...",
            "processing": "กำลังประมวลผล...",
            "search": "ค้นหา:",
            "searchPlaceholder": "พิมพ์เพื่อค้นหา...",
            "zeroRecords": "ไม่พบข้อมูลที่ค้นหา",
            "paginate": {
                "first": "หน้าแรก",
                "last": "หน้าสุดท้าย",
                "next": "ถัดไป",
                "previous": "ก่อนหน้า"
            },
            "aria": {
                "sortAscending": ": เรียงจากน้อยไปมาก",
                "sortDescending": ": เรียงจากมากไปน้อย"
            }
        },
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "ทั้งหมด"]],
        columnDefs: [
            {
                orderable: false,
                targets: [3] // Actions column
            }
        ],
        order: [[0, 'asc']],
        buttons: [
            {
                extend: 'excel',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: {
                    columns: [0, 1, 2]
                }
            },
            {
                extend: 'pdf',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                exportOptions: {
                    columns: [0, 1, 2]
                }
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> Print',
                className: 'btn btn-info btn-sm',
                exportOptions: {
                    columns: [0, 1, 2]
                }
            }
        ]
    });

    // Custom filters
    $('#subject-filter').on('change', function() {
        var val = this.value;
        table.column(0).search(val).draw();
    });

    // Modern modal trigger
    $('[onclick*="import-modal"]').off('click').on('click', function(e) {
        e.preventDefault();
        $('#import-modal').modal('show');
    });

    // Tooltip initialization
    $('[title]').tooltip();

    // Confirm delete with SweetAlert2
    $(document).on('click', '.btn-outline-danger', function(e) {
        e.preventDefault();
        const form = $(this).closest('form');

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '❌ ยืนยันการลบ',
                text: 'คุณแน่ใจหรือไม่ว่าต้องการลบข้อสอบนี้?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '✅ ใช่ ลบเลย!',
                cancelButtonText: '❌ ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        } else {
            if (confirm('คุณแน่ใจหรือไม่ว่าต้องการลบข้อสอบนี้?')) {
                form.submit();
            }
        }
    });
});

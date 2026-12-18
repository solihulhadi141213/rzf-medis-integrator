$(document).ready(function () {
    // ---------- State halaman ----------
    const inpatientState = {
        level: 'class',
        classId: 0,
        className: '',
        roomId: 0,
        roomName: '',
        page: 1,
        keyword: ''
    };

    // ---------- Toast ----------
    function tampilkanToastInpatient(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan || 'Data rawat inap berhasil diproses.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // ---------- Header tabel ----------
    function setTableHeader() {
        let html = '';
        if (inpatientState.level === 'class') {
            html = '<tr><th class="text-center">No</th><th>Kode Kelas</th><th>Nama Kelas</th><th>ID Location</th><th>Status</th><th class="text-center">Opsi</th></tr>';
        } else if (inpatientState.level === 'room') {
            html = '<tr><th class="text-center">No</th><th>Kode Ruangan</th><th>Nama Ruangan</th><th>ID Location</th><th>Status</th><th class="text-center">Opsi</th></tr>';
        } else {
            html = '<tr><th class="text-center">No</th><th>Kode Tempat Tidur</th><th>Nama Tempat Tidur</th><th>Gender</th><th>ID Location</th><th>Status</th><th class="text-center">Opsi</th></tr>';
        }
        $('#inpatient_table_head').html(html);
    }

    // ---------- Judul untuk kembali ke tab induk ----------
    function setParentTitle(title, parentLevel, parentLabel) {
        const button = $('<button>', {
            type: 'button',
            'aria-label': 'Kembali ke ' + parentLabel,
            'data-parent-level': parentLevel,
            title: 'Kembali ke ' + parentLabel
        }).addClass('btn btn-link app-card-title p-0 text-decoration-none text-dark');

        button.append($('<i>').addClass('bi bi-arrow-left-circle me-2').attr('aria-hidden', 'true'));
        button.append(document.createTextNode(title + ' '));
        button.append($('<span>').addClass('small fw-normal text-muted').text('(Kembali ke ' + parentLabel + ')'));
        $('#inpatient_table_title').empty().append(button);
    }

    // ---------- Muat tabel ----------
    function tabelInpatient() {
        setTableHeader();
        const target = $('#tabel_inpatient');
        target.addClass('blur-loading');
        $.ajax({
            url: '_Page/Inpatient/TabelInpatient.php',
            type: 'GET',
            data: {
                level: inpatientState.level,
                class_id: inpatientState.classId,
                room_id: inpatientState.roomId,
                page: inpatientState.page,
                keyword: inpatientState.keyword
            },
            success: function (data) {
                const wrapper = $('<div>').html(data);
                const rows = wrapper.find('tr');
                const firstRow = rows.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                pageCount = isNaN(pageCount) ? 0 : pageCount;
                currentPage = isNaN(currentPage) ? 1 : currentPage;
                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rows).css('opacity', '1');
                    inpatientState.page = currentPage;
                    $('#inpatient_page_info').text(currentPage + ' / ' + pageCount);
                    $('#inpatient_previous_page').prop('disabled', currentPage <= 1);
                    $('#inpatient_next_page').prop('disabled', currentPage >= pageCount);
                    target.removeClass('blur-loading');
                }, 100);
            },
            error: function () {
                target.removeClass('blur-loading').html(
                    $('<tr>').append($('<td>').attr('colspan', 7).addClass('text-center text-danger py-4').text('Gagal memuat data rawat inap.'))
                );
            }
        });
    }

    // ---------- Navigasi tabs ----------
    function setTabs() {
        $('[data-tab-level="room"]').toggleClass('d-none', inpatientState.classId < 1);
        $('[data-tab-level="bed"]').toggleClass('d-none', inpatientState.roomId < 1);
        $('#inpatientTabs .nav-link').removeClass('active').attr('aria-selected', 'false');
        $('#inpatientTabs .nav-link[data-level="' + inpatientState.level + '"]').addClass('active').attr('aria-selected', 'true');

        if (inpatientState.level === 'class') {
            $('#inpatient_table_title').text('Data Kelas Rawat Inap');
            $('#inpatient_context').text('');
            $('#inpatient_add_button').html('<i class="bi bi-plus-lg me-1"></i>Tambah Kelas Inap');
        } else if (inpatientState.level === 'room') {
            setParentTitle('Data Ruang Rawat', 'class', 'Kelas Rawat Inap');
            $('#inpatient_context').text('Kelas: ' + inpatientState.className);
            $('#inpatient_add_button').html('<i class="bi bi-plus-lg me-1"></i>Tambah Ruang Inap');
        } else {
            setParentTitle('Data Tempat Tidur', 'room', 'Ruang Rawat');
            $('#inpatient_context').text(inpatientState.className + ' / ' + inpatientState.roomName);
            $('#inpatient_add_button').html('<i class="bi bi-plus-lg me-1"></i>Tambah Tempat Tidur');
        }
    }

    function changeTab(level) {
        if (level === 'room' && inpatientState.classId < 1) return;
        if (level === 'bed' && inpatientState.roomId < 1) return;
        inpatientState.level = level;
        inpatientState.page = 1;
        setTabs();
        tabelInpatient();
    }

    $(document).on('click', '#inpatientTabs .nav-link', function () {
        changeTab($(this).attr('data-level'));
    });

    $(document).on('click', '#inpatient_table_title [data-parent-level]', function () {
        const parentLevel = $(this).attr('data-parent-level');
        if (parentLevel) {
            changeTab(parentLevel);
        }
    });

    $('#inpatient_previous_page').on('click', function () {
        if (inpatientState.page > 1) {
            inpatientState.page -= 1;
            tabelInpatient();
        }
    });
    $('#inpatient_next_page').on('click', function () {
        inpatientState.page += 1;
        tabelInpatient();
    });

    // ---------- Buka ruangan dan tempat tidur ----------
    $(document).on('click', '.inpatient-open-room', function () {
        inpatientState.classId = parseInt($(this).attr('data-id'), 10);
        inpatientState.className = $(this).attr('data-name') || '';
        inpatientState.roomId = 0;
        inpatientState.roomName = '';
        changeTab('room');
    });
    $(document).on('click', '.inpatient-open-bed', function () {
        inpatientState.roomId = parseInt($(this).attr('data-id'), 10);
        inpatientState.roomName = $(this).attr('data-name') || '';
        changeTab('bed');
    });

    // ---------- Dropdown ----------
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('inpatientPlaceholder')) return;
        const placeholder = document.createComment('inpatient-dropdown-menu');
        menu.before(placeholder);
        menu.data('inpatientPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('inpatientPlaceholder');
        }).first();
        const placeholder = menu.data('inpatientPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('inpatientPlaceholder');
    });

    // ---------- Helper modal dan form ----------
    function loadForm(containerId, submitId, level, action, id) {
        $(submitId).prop('disabled', true);
        $(containerId).html('<div class="text-center text-muted py-3">Memuat formulir...</div>');
        $.ajax({
            url: '_Page/Inpatient/FormInpatient.php',
            type: 'GET',
            data: {
                level: level,
                action: action,
                id: id || 0,
                class_id: inpatientState.classId,
                room_id: inpatientState.roomId
            },
            success: function (data) {
                $(containerId).html(data);
                $(submitId).prop('disabled', false);
            },
            error: function () {
                $(containerId).html($('<div>').addClass('alert alert-danger mb-0').text('Formulir tidak dapat dimuat.'));
            }
        });
    }

    $('#inpatient_add_button').on('click', function () {
        loadForm('#inpatient_add_form_container', '#inpatient_add_submit', inpatientState.level, 'add', 0);
        new bootstrap.Modal(document.getElementById('ModalTambahInpatient')).show();
    });

    $(document).on('click', '.inpatient-edit', function () {
        loadForm('#inpatient_edit_form_container', '#inpatient_edit_submit', $(this).attr('data-level'), 'edit', $(this).attr('data-id'));
        new bootstrap.Modal(document.getElementById('ModalEditInpatient')).show();
    });
    $(document).on('click', '.inpatient-detail', function () {
        $('#inpatient_detail_body').html('<div class="text-center text-muted py-3">Memuat detail...</div>');
        new bootstrap.Modal(document.getElementById('ModalDetailInpatient')).show();
        $.ajax({
            url: '_Page/Inpatient/FormInpatient.php',
            type: 'GET',
            data: { level: $(this).attr('data-level'), action: 'detail', id: $(this).attr('data-id') },
            success: function (data) { $('#inpatient_detail_body').html(data); },
            error: function () { $('#inpatient_detail_body').html($('<div>').addClass('alert alert-danger mb-0').text('Detail tidak dapat dimuat.')); }
        });
    });
    $(document).on('click', '.inpatient-delete', function () {
        loadForm('#inpatient_delete_body', '#inpatient_delete_submit', $(this).attr('data-level'), 'delete', $(this).attr('data-id'));
        new bootstrap.Modal(document.getElementById('ModalHapusInpatient')).show();
    });

    // ---------- Generate kode dan lokasi ----------
    $(document).on('click', '.inpatient-generate-code', function () {
        const prefix = $(this).attr('data-prefix') || 'INP';
        const input = $(this).closest('.input-group').find('input').first();
        const random = Math.random().toString(36).toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 8);
        input.val(prefix + '-' + random);
    });
    $(document).on('change', '.inpatient_generate_location', function () {
        const input = $(this).closest('.mb-3').find('input[name="satuSehatCode"]').first();
        input.prop('readonly', $(this).is(':checked'));
        if ($(this).is(':checked')) input.val('');
    });

    // ---------- Submit CRUD ----------
    function submitInpatient(form, modalId, submitId, notificationId, successMessage) {
        const button = $(submitId);
        const original = button.html();
        $(notificationId).html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Memproses...');
        $.ajax({
            url: '_Page/Inpatient/ProsesInpatient.php',
            type: 'POST',
            data: $(form).serialize(),
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    bootstrap.Modal.getInstance(document.getElementById(modalId)).hide();
                    tampilkanToastInpatient(response.message || successMessage);
                    inpatientState.page = 1;
                    tabelInpatient();
                } else {
                    $(notificationId).append($('<div>').addClass('alert alert-danger').text(response.message));
                }
            },
            error: function () {
                $(notificationId).append($('<div>').addClass('alert alert-danger').text('Terjadi kesalahan pada server.'));
            },
            complete: function () {
                button.prop('disabled', false).html(original);
            }
        });
    }

    $(document).on('submit', '#ProsesTambahInpatient', function (event) {
        event.preventDefault();
        submitInpatient(this, 'ModalTambahInpatient', '#inpatient_add_submit', '#NotifikasiTambahInpatient', 'Data berhasil ditambahkan.');
    });
    $(document).on('submit', '#ProsesEditInpatient', function (event) {
        event.preventDefault();
        submitInpatient(this, 'ModalEditInpatient', '#inpatient_edit_submit', '#NotifikasiEditInpatient', 'Data berhasil diperbarui.');
    });
    $(document).on('submit', '#ProsesHapusInpatient', function (event) {
        event.preventDefault();
        submitInpatient(this, 'ModalHapusInpatient', '#inpatient_delete_submit', '#NotifikasiHapusInpatient', 'Data berhasil dihapus.');
    });

    // ---------- Pencarian ----------
    $(document).on('submit', '#FormCariInpatient', function (event) {
        event.preventDefault();
        inpatientState.keyword = $('#inpatient_search_keyword').val().trim();
        inpatientState.page = 1;
        bootstrap.Modal.getInstance(document.getElementById('ModalCariInpatient')).hide();
        tabelInpatient();
    });
    $('#ModalCariInpatient').on('shown.bs.modal', function () {
        $('#inpatient_search_keyword').trigger('focus');
    });

    // ---------- Export ----------
    $('#inpatientExportButton').on('click', function () {
        $('#inpatient_export_error').addClass('d-none').text('');
        new bootstrap.Modal(document.getElementById('ModalExportInpatient')).show();
        $.ajax({
            url: '_Page/Inpatient/ProsesExportInpatient.php',
            type: 'GET',
            data: {
                count_only: 1,
                level: inpatientState.level,
                class_id: inpatientState.classId,
                room_id: inpatientState.roomId,
                keyword: inpatientState.keyword
            },
            dataType: 'json',
            success: function (response) {
                $('#inpatient_export_count').text(response.count || 0);
            },
            error: function () {
                $('#inpatient_export_count').text('0');
                $('#inpatient_export_error').removeClass('d-none').text('Jumlah data tidak dapat dihitung.');
            }
        });
        const params = $.param({
            level: inpatientState.level,
            class_id: inpatientState.classId,
            room_id: inpatientState.roomId,
            keyword: inpatientState.keyword
        });
        $('#inpatient_export_download').attr('href', '_Page/Inpatient/ProsesExportInpatient.php?' + params);
    });

    // ---------- Inisialisasi ----------
    setTabs();
    setTableHeader();
    tabelInpatient();
});

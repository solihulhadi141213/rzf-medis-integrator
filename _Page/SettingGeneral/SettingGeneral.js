$(function () {
    // Ambil elemen halaman dan modal yang digunakan pada alur pengaturan.
    const $table = $('#tabel_setting_general');
    const $filter = $('#FormFilterSetting');
    const formModal = document.getElementById('ModalFormSetting');
    const detailModal = document.getElementById('ModalDetailSetting');
    const deleteModal = document.getElementById('ModalHapusSetting');
    const formModalInstance = formModal ? bootstrap.Modal.getOrCreateInstance(formModal) : null;
    const detailModalInstance = detailModal ? bootstrap.Modal.getOrCreateInstance(detailModal) : null;
    const deleteModalInstance = deleteModal ? bootstrap.Modal.getOrCreateInstance(deleteModal) : null;

    if (!$table.length || !$filter.length) return;

    // Tampilkan umpan balik singkat menggunakan komponen toast halaman utama.
    function showSuccessToast(message) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(message);
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Muat daftar data dan perbarui informasi halaman.
    function loadSettings() {
        $table.addClass('blur-loading');
        $.ajax({
            type: 'POST',
            url: '_Page/SettingGeneral/TabelSettingGeneral.php',
            data: $filter.serialize(),
            success: function (html) {
                const $rows = $('<div>').html(html).find('tr');
                const $firstRow = $rows.first();
                const pageCount = parseInt($firstRow.attr('data-page-count'), 10) || 0;
                const currentPage = parseInt($firstRow.attr('data-current-page'), 10) || 0;

                $table.html($rows).removeClass('blur-loading');
                $('#setting_page_info').text(currentPage + ' / ' + pageCount);
                $('#setting_previous_page').prop('disabled', currentPage <= 1);
                $('#setting_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                if (currentPage > 0) $('#setting_page_filter').val(currentPage);
            },
            error: function () {
                $table.html('<tr><td colspan="6" class="text-center text-danger py-4">Data pengaturan gagal dimuat.</td></tr>')
                    .removeClass('blur-loading');
            }
        });
    }

    // Reset form, status pesan, pilihan hapus logo, dan pratinjau.
    function resetSettingForm() {
        const form = document.getElementById('FormSettingGeneral');
        if (form) form.reset();
        $('#setting_id').val('');
        $('#ModalFormSettingLabel').html('<i class="bi bi-gear" aria-hidden="true"></i> Tambah <i>Setting</i>');
        $('#setting_form_error').addClass('d-none').text('');
        $('#remove_square_wrap, #remove_horizontal_wrap, #preview_square_wrap, #preview_horizontal_wrap').addClass('d-none');
        $('#remove_logo_square, #remove_logo_horizontal').prop('checked', false).prop('disabled', false);
        $('.setting-logo-input').prop('disabled', false);
        $('#dropzoneLogoSquare, #dropzoneLogoHorizontal').prop('disabled', false).removeClass('drag-over');
        $('#dropzoneLogoSquareText, #dropzoneLogoHorizontalText').text('Seret logo ke sini atau klik untuk memilih');
        $('#setting_save_button').prop('disabled', false).html('<i class="bi bi-save" aria-hidden="true"></i> Simpan');
        $('#preview_logo_square, #preview_logo_horizontal').each(function () {
            const objectUrl = $(this).data('objectUrl');
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            $(this).removeData('objectUrl').removeAttr('src');
        });
    }

    // Tampilkan data sebagai teks DOM agar nilai database tidak dianggap sebagai HTML.
    function appendDetail($container, label, value) {
        const $row = $('<div class="row mb-2">');
        $row.append($('<div class="col-sm-4 text-muted">').text(label));
        $row.append($('<div class="col-sm-8 text-break">').text(value || '-'));
        $container.append($row);
    }

    function appendDetailLogo($container, label, filename, square) {
        const $row = $('<div class="row mb-3 align-items-center">');
        $row.append($('<div class="col-sm-4 text-muted">').text(label));
        const $content = $('<div class="col-sm-8">');
        if (filename) {
            const $image = $('<img class="setting-logo-preview">')
                .attr('src', 'Storage/Img/logo/' + encodeURIComponent(filename))
                .attr('alt', label);
            if (square) $image.addClass('setting-logo-preview-square');
            $content.append($image);
        } else {
            $content.text('-');
        }
        $row.append($content);
        $container.append($row);
    }

    // Pindahkan menu opsi keluar dari area tabel agar tidak terpotong overflow.
    $(document).on('show.bs.dropdown', '.setting-table-wrap .dropdown', function () {
        const $menu = $(this).children('.dropdown-menu').first();
        if (!$menu.length || $menu.data('settingDropdownPlaceholder')) return;
        const placeholder = document.createComment('setting-dropdown-menu');
        $menu.before(placeholder);
        $menu.data('settingDropdownPlaceholder', placeholder);
        $('body').append($menu);
    });

    // Kembalikan menu ke tabel setelah daftar opsi ditutup.
    $(document).on('hidden.bs.dropdown', '.setting-table-wrap .dropdown', function () {
        const $menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('settingDropdownPlaceholder');
        }).first();
        const placeholder = $menu.data('settingDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore($menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        $menu.removeData('settingDropdownPlaceholder');
    });

    // Muat satu detail pengaturan ke modal.
    $(document).on('click', '.setting-detail', function () {
        const id = $(this).data('id');
        const $body = $('#setting_detail_body').empty().append('<div class="text-center text-muted">Memuat data...</div>');
        detailModalInstance.show();

        $.post('_Page/SettingGeneral/DetailSettingGeneral.php', {
            id_setting: id,
            csrf_token: $('#FormFilterSetting [name="csrf_token"]').val()
        }, function (response) {
            $body.empty();
            if (!response || response.status !== 'success') {
                $body.append($('<div class="alert alert-danger">').text(response && response.message ? response.message : 'Detail pengaturan gagal dimuat.'));
                return;
            }

            const data = response.data;
            appendDetail($body, 'Lingkungan', data.setting_name);
            appendDetail($body, 'URL dasar', data.base_url);
            appendDetail($body, 'Nama fasilitas', data.hospital_name);
            appendDetail($body, 'Alamat fasilitas', data.hospital_address);
            appendDetail($body, 'Kontak fasilitas', data.hospital_contact);
            appendDetail($body, 'Email fasilitas', data.hospital_email);
            appendDetail($body, 'Kode fasilitas', data.hospital_code);
            appendDetail($body, 'Nama pimpinan', data.hospital_manager);
            appendDetail($body, 'Status', Number(data.status) === 1 ? 'Aktif' : 'Tidak aktif');
            appendDetailLogo($body, 'Logo persegi, rasio 1:1', data.logo_square, true);
            appendDetailLogo($body, 'Logo horizontal, rasio 16:9', data.logo_horizontal, false);
        }, 'json').fail(function () {
            $body.empty().append($('<div class="alert alert-danger">').text('Detail pengaturan gagal dimuat.'));
        });
    });

    // Ambil nilai record lalu buka form edit.
    $(document).on('click', '.setting-edit', function () {
        const id = $(this).data('id');
        resetSettingForm();
        $('#ModalFormSettingLabel').html('<i class="bi bi-pencil-square" aria-hidden="true"></i> Edit <i>Setting</i>');
        $('#setting_save_button').prop('disabled', true);
        formModalInstance.show();

        $.post('_Page/SettingGeneral/DetailSettingGeneral.php', {
            id_setting: id,
            csrf_token: $('#FormFilterSetting [name="csrf_token"]').val()
        }, function (response) {
            if (!response || response.status !== 'success') {
                $('#setting_form_error').removeClass('d-none').text(response && response.message ? response.message : 'Data pengaturan gagal dimuat.');
                return;
            }

            const data = response.data;
            $('#setting_id').val(data.id_setting);
            $('#setting_name').val(data.setting_name);
            $('#setting_status').val(String(data.status));
            $('#base_url').val(data.base_url);
            $('#hospital_name').val(data.hospital_name);
            $('#hospital_address').val(data.hospital_address);
            $('#hospital_contact').val(data.hospital_contact);
            $('#hospital_email').val(data.hospital_email);
            $('#hospital_code').val(data.hospital_code);
            $('#hospital_manager').val(data.hospital_manager);

            if (data.logo_square) {
                $('#remove_square_wrap, #preview_square_wrap').removeClass('d-none');
                $('#preview_logo_square').attr('src', 'Storage/Img/logo/' + encodeURIComponent(data.logo_square));
            }
            if (data.logo_horizontal) {
                $('#remove_horizontal_wrap, #preview_horizontal_wrap').removeClass('d-none');
                $('#preview_logo_horizontal').attr('src', 'Storage/Img/logo/' + encodeURIComponent(data.logo_horizontal));
            }
            $('#setting_save_button').prop('disabled', false);
        }, 'json').fail(function () {
            $('#setting_form_error').removeClass('d-none').text('Data pengaturan gagal dimuat.');
        });
    });

    // Buka form tambah dalam keadaan bersih.
    $('[data-bs-target="#ModalFormSetting"]').on('click', resetSettingForm);
    $('#ModalFormSetting').on('hidden.bs.modal', resetSettingForm);

    // Pratinjau berkas logo yang dipilih dan batasi ukuran pada sisi browser.
    $('.setting-logo-input').on('change', function () {
        const input = this;
        const isSquare = input.id === 'logo_square';
        const $dropzoneText = $(isSquare ? '#dropzoneLogoSquareText' : '#dropzoneLogoHorizontalText');
        const $previewWrap = $(isSquare ? '#preview_square_wrap' : '#preview_horizontal_wrap');
        const $preview = $(isSquare ? '#preview_logo_square' : '#preview_logo_horizontal');
        const file = input.files && input.files[0];
        const oldUrl = $preview.data('objectUrl');

        $dropzoneText.text(file ? file.name : 'Seret logo ke sini atau klik untuk memilih');
        if (oldUrl) URL.revokeObjectURL(oldUrl);
        $preview.removeData('objectUrl');
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            input.value = '';
            $dropzoneText.text('Seret logo ke sini atau klik untuk memilih');
            $('#setting_form_error').removeClass('d-none').text('Setiap file logo maksimal 2 MB.');
            return;
        }

        const objectUrl = URL.createObjectURL(file);
        $preview.data('objectUrl', objectUrl).attr('src', objectUrl);
        $previewWrap.removeClass('d-none');
        $('#setting_form_error').addClass('d-none').text('');
    });

    // Buka pemilih berkas dan terima logo yang diseret ke masing-masing dropzone.
    document.querySelectorAll('.dropzone-setting').forEach(function (dropzone) {
        const input = document.getElementById(dropzone.dataset.input);
        if (!input) return;

        dropzone.addEventListener('click', function () {
            if (!input.disabled) input.click();
        });
        dropzone.addEventListener('dragover', function (event) {
            event.preventDefault();
            if (!input.disabled) dropzone.classList.add('drag-over');
        });
        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('drag-over');
        });
        dropzone.addEventListener('drop', function (event) {
            event.preventDefault();
            dropzone.classList.remove('drag-over');
            if (input.disabled || !event.dataTransfer.files.length) return;

            try {
                const transfer = new DataTransfer();
                transfer.items.add(event.dataTransfer.files[0]);
                input.files = transfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            } catch (error) {
                $('#setting_form_error').removeClass('d-none').text('Berkas tidak dapat dipilih. Gunakan tombol dropzone untuk memilih berkas.');
            }
        });
    });

    // Menghapus logo lama hanya jika pengganti baru sudah dipilih.
    $('#remove_logo_square, #remove_logo_horizontal').on('change', function () {
        const inputId = this.id === 'remove_logo_square' ? '#logo_square' : '#logo_horizontal';
        const dropzoneId = this.id === 'remove_logo_square' ? '#dropzoneLogoSquare' : '#dropzoneLogoHorizontal';
        $(inputId).prop('disabled', this.checked);
        $(dropzoneId).prop('disabled', this.checked);
    });

    // Simpan data baru atau perubahan dengan perlindungan token CSRF.
    $('#FormSettingGeneral').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#setting_save_button');
        const buttonHtml = $button.html();
        const formData = new FormData(this);
        $('#setting_form_error').addClass('d-none').text('');
        $button.prop('disabled', true).text('Menyimpan...');

        $.ajax({
            url: '_Page/SettingGeneral/ProsesSimpan.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response && response.status === 'success') {
                    formModalInstance.hide();
                    loadSettings();
                    showSuccessToast('Pengaturan berhasil disimpan.');
                } else {
                    $('#setting_form_error').removeClass('d-none').text(response && response.message ? response.message : 'Pengaturan gagal disimpan.');
                }
            },
            error: function () {
                $('#setting_form_error').removeClass('d-none').text('Pengaturan gagal disimpan. Periksa koneksi lalu coba lagi.');
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonHtml);
            }
        });
    });

    // Siapkan konfirmasi hapus.
    $(document).on('click', '.setting-delete', function () {
        const id = $(this).data('id');
        $('#delete_setting_id').val($(this).data('id'));
        $('#setting_delete_error').addClass('d-none').text('');
        $('#delete_setting_details').empty().append('<div class="text-muted small">Memuat detail pengaturan...</div>');
        $('#setting_delete_button').prop('disabled', true);
        deleteModalInstance.show();

        $.post('_Page/SettingGeneral/DetailSettingGeneral.php', {
            id_setting: id,
            csrf_token: $('#FormFilterSetting [name="csrf_token"]').val()
        }, function (response) {
            const $details = $('#delete_setting_details').empty();
            if (!response || response.status !== 'success') {
                $details.append($('<div class="text-danger small">').text(response && response.message ? response.message : 'Detail pengaturan gagal dimuat.'));
                return;
            }

            const data = response.data;
            appendDetail($details, 'ID pengaturan', data.id_setting);
            appendDetail($details, 'Lingkungan', data.setting_name);
            appendDetail($details, 'URL dasar', data.base_url);
            appendDetail($details, 'Nama fasilitas', data.hospital_name);
            appendDetail($details, 'Alamat fasilitas', data.hospital_address);
            appendDetail($details, 'Kontak fasilitas', data.hospital_contact);
            appendDetail($details, 'Email fasilitas', data.hospital_email);
            appendDetail($details, 'Kode fasilitas', data.hospital_code);
            appendDetail($details, 'Nama pimpinan', data.hospital_manager);
            appendDetail($details, 'Status', Number(data.status) === 1 ? 'Aktif' : 'Tidak aktif');
            $('#setting_delete_button').prop('disabled', false);
        }, 'json').fail(function () {
            $('#delete_setting_details').empty().append(
                $('<div class="text-danger small">').text('Detail pengaturan gagal dimuat.')
            );
        });
    });

    // Hapus data setelah pengguna mengonfirmasi.
    $('#FormHapusSetting').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#setting_delete_button');
        if ($button.prop('disabled')) return;
        $button.prop('disabled', true);
        $.ajax({
            url: '_Page/SettingGeneral/ProsesHapus.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                if (response && response.status === 'success') {
                    deleteModalInstance.hide();
                    loadSettings();
                    showSuccessToast('Pengaturan berhasil dihapus.');
                } else {
                    $('#setting_delete_error').removeClass('d-none').text(response && response.message ? response.message : 'Pengaturan gagal dihapus.');
                }
            },
            error: function () {
                $('#setting_delete_error').removeClass('d-none').text('Pengaturan gagal dihapus. Periksa koneksi lalu coba lagi.');
            },
            complete: function () {
                $button.prop('disabled', false);
            }
        });
    });

    // Terapkan filter dan kendalikan paging.
    $filter.on('submit', function (event) {
        event.preventDefault();
        $('#setting_page_filter').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterSetting')).hide();
        loadSettings();
    });
    $('#setting_previous_page').on('click', function () {
        $('#setting_page_filter').val(Math.max(1, (parseInt($('#setting_page_filter').val(), 10) || 1) - 1));
        loadSettings();
    });
    $('#setting_next_page').on('click', function () {
        $('#setting_page_filter').val((parseInt($('#setting_page_filter').val(), 10) || 1) + 1);
        loadSettings();
    });

    loadSettings();
});

$(function () {
    // Ambil elemen halaman dan modal yang digunakan pada alur email gateway.
    const $table = $('#tabel_email_gateway');
    const $filter = $('#ProsesFilterEmailGateway');

    if (!$table.length || !$filter.length) return;

    const formModal = document.getElementById('ModalFormEmailGateway');
    const editModal = document.getElementById('ModalEditEmailGateway');
    const detailModal = document.getElementById('ModalDetailEmailGateway');
    const deleteModal = document.getElementById('ModalHapusEmailGateway');
    const sendModal = document.getElementById('ModalKirimEmailGateway');

    const formModalInstance = formModal ? bootstrap.Modal.getOrCreateInstance(formModal) : null;
    const editModalInstance = editModal ? bootstrap.Modal.getOrCreateInstance(editModal) : null;
    const detailModalInstance = detailModal ? bootstrap.Modal.getOrCreateInstance(detailModal) : null;
    const deleteModalInstance = deleteModal ? bootstrap.Modal.getOrCreateInstance(deleteModal) : null;
    const sendModalInstance = sendModal ? bootstrap.Modal.getOrCreateInstance(sendModal) : null;

    // Tampilkan umpan balik singkat menggunakan komponen toast halaman utama.
    function showToast(message) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;

        $('#toastMessage').text(message || 'Data email gateway berhasil disimpan.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Muat daftar data dan perbarui informasi halaman.
    function loadEmailGateways() {
        $table.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: '_Page/EmailGateway/TabelEmailGateway.php',
            data: $filter.serialize(),
            success: function (html) {
                const $rows = $('<div>').html(html).find('tr');
                const $firstRow = $rows.first();
                const pageCount = parseInt($firstRow.attr('data-page-count'), 10) || 0;
                const currentPage = parseInt($firstRow.attr('data-current-page'), 10) || 0;

                $table.html($rows).removeClass('blur-loading');
                $('#email_page_info').text(currentPage + ' / ' + pageCount);
                $('#email_previous_page').prop('disabled', currentPage <= 1);
                $('#email_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);

                if (currentPage > 0) {
                    $('#email_page_filter').val(currentPage);
                }
            },
            error: function () {
                $table.html('<tr><td colspan="7" class="text-center text-danger py-4">Data email gateway gagal dimuat.</td></tr>')
                    .removeClass('blur-loading');
            }
        });
    }

    // Muat detail data ke modal.
    function loadDetail(id) {
        $('#FormDetailEmailGateway').html('<div class="text-center text-muted">Memuat data...</div>');

        $.ajax({
            url: '_Page/EmailGateway/FormDetailEmailGateway.php',
            type: 'POST',
            data: { id_setting_email_gateway: id },
            dataType: 'html',
            success: function (html) {
                $('#FormDetailEmailGateway').html(html);
            },
            error: function () {
                $('#FormDetailEmailGateway').html('<div class="alert alert-danger">Detail email gateway gagal dimuat.</div>');
            }
        });
    }

    // Muat form edit dan aktifkan tombol simpan.
    function loadEdit(id) {
        $('#FormEditEmailGateway').html('<div class="text-center text-muted">Memuat data...</div>');
        $('#email_edit_error').addClass('d-none').text('');
        $('#email_edit_button').prop('disabled', true);

        $.ajax({
            url: '_Page/EmailGateway/FormEditEmailGateway.php',
            type: 'POST',
            data: { id_setting_email_gateway: id },
            dataType: 'html',
            success: function (html) {
                $('#FormEditEmailGateway').html(html);
                $('#email_edit_button').prop('disabled', false);
            },
            error: function () {
                $('#FormEditEmailGateway').html('<div class="alert alert-danger">Form edit gagal dimuat.</div>');
                $('#email_edit_error').removeClass('d-none').text('Form edit gagal dimuat. Periksa koneksi lalu coba lagi.');
            }
        });
    }

    // Muat konfirmasi hapus dan aktifkan tombol hapus.
    function loadDelete(id) {
        $('#FormHapusEmailGateway').html('<div class="text-muted small">Memuat detail pengaturan...</div>');
        $('#email_delete_error').addClass('d-none').text('');
        $('#email_delete_button').prop('disabled', true);

        $.ajax({
            url: '_Page/EmailGateway/FormHapusEmailGateway.php',
            type: 'POST',
            data: { id_setting_email_gateway: id },
            dataType: 'html',
            success: function (html) {
                $('#FormHapusEmailGateway').html(html);
                $('#email_delete_button').prop('disabled', false);
            },
            error: function () {
                $('#FormHapusEmailGateway').html('<div class="alert alert-danger">Detail hapus gagal dimuat.</div>');
                $('#email_delete_error').removeClass('d-none').text('Detail hapus gagal dimuat. Periksa koneksi lalu coba lagi.');
            }
        });
    }

    // Muat formulir pengiriman uji.
    function loadSend(id) {
        $('#FormKirimEmailGateway').html('<div class="text-muted small">Memuat formulir...</div>');
        $('#email_send_result').empty();
        $('#email_send_error').addClass('d-none').text('');
        $('#email_send_button').prop('disabled', true);

        $.ajax({
            url: '_Page/EmailGateway/FormKirimEmailGateway.php',
            type: 'POST',
            data: { id_setting_email_gateway: id },
            dataType: 'html',
            success: function (html) {
                $('#FormKirimEmailGateway').html(html);
                $('#email_send_button').prop('disabled', false);
            },
            error: function () {
                $('#FormKirimEmailGateway').html('<div class="alert alert-danger">Formulir pengiriman gagal dimuat.</div>');
                $('#email_send_error').removeClass('d-none').text('Formulir pengiriman gagal dimuat. Periksa koneksi lalu coba lagi.');
            }
        });
    }

    // Pindahkan menu opsi keluar dari area tabel agar tidak terpotong overflow.
    $(document).on('show.bs.dropdown', '.email-table-wrap .dropdown', function () {
        const $menu = $(this).children('.dropdown-menu').first();
        if (!$menu.length || $menu.data('emailDropdownPlaceholder')) return;

        const placeholder = document.createComment('email-dropdown-menu');
        $menu.before(placeholder);
        $menu.data('emailDropdownPlaceholder', placeholder);
        $('body').append($menu);
    });

    // Kembalikan menu ke tabel setelah daftar opsi ditutup.
    $(document).on('hidden.bs.dropdown', '.email-table-wrap .dropdown', function () {
        const $menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('emailDropdownPlaceholder');
        }).first();

        const placeholder = $menu.data('emailDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore($menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        $menu.removeData('emailDropdownPlaceholder');
    });

    // Bila tombol tambah ditekan, siapkan form dalam keadaan bersih.
    $('[data-bs-target="#ModalFormEmailGateway"]').on('click', function () {
        $('#ProsesTambahEmailGateway')[0].reset();
        $('#email_form_error').addClass('d-none').text('');
        $('#email_save_button').prop('disabled', false).html('<i class="bi bi-save" aria-hidden="true"></i> Simpan');
    });

    $('#ModalFormEmailGateway').on('hidden.bs.modal', function () {
        $('#ProsesTambahEmailGateway')[0].reset();
        $('#email_form_error').addClass('d-none').text('');
    });

    // Simpan data baru.
    $('#ProsesTambahEmailGateway').on('submit', function (event) {
        event.preventDefault();

        const $button = $('#email_save_button');
        const buttonHtml = $button.html();
        const formData = new FormData(this);

        $('#email_form_error').addClass('d-none').text('');
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: '_Page/EmailGateway/ProsesTambah.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response && response.status === 'success') {
                    bootstrap.Modal.getOrCreateInstance(formModal).hide();
                    loadEmailGateways();
                    showToast('Email gateway berhasil ditambahkan.');
                } else {
                    $('#email_form_error').removeClass('d-none').text(response && response.message ? response.message : 'Email gateway gagal disimpan.');
                }
            },
            error: function () {
                $('#email_form_error').removeClass('d-none').text('Email gateway gagal disimpan. Periksa koneksi lalu coba lagi.');
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonHtml);
            }
        });
    });

    // Buka modal edit dengan data terlebih dahulu.
    $(document).on('click', '.email-edit', function () {
        const id = $(this).data('id');
        editModalInstance.show();
        loadEdit(id);
    });

    // Simpan perubahan data.
    $('#ProsesEditEmailGateway').on('submit', function (event) {
        event.preventDefault();

        const $button = $('#email_edit_button');
        const buttonHtml = $button.html();
        const formData = new FormData(this);

        $('#email_edit_error').addClass('d-none').text('');
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: '_Page/EmailGateway/ProsesEdit.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response && response.status === 'success') {
                    bootstrap.Modal.getOrCreateInstance(editModal).hide();
                    loadEmailGateways();
                    showToast('Email gateway berhasil diperbarui.');
                } else {
                    $('#email_edit_error').removeClass('d-none').text(response && response.message ? response.message : 'Email gateway gagal diperbarui.');
                }
            },
            error: function () {
                $('#email_edit_error').removeClass('d-none').text('Email gateway gagal diperbarui. Periksa koneksi lalu coba lagi.');
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonHtml);
            }
        });
    });

    // Buka modal detail.
    $(document).on('click', '.email-detail', function () {
        const id = $(this).data('id');
        detailModalInstance.show();
        loadDetail(id);
    });

    // Buka modal konfirmasi hapus.
    $(document).on('click', '.email-delete', function () {
        const id = $(this).data('id');
        deleteModalInstance.show();
        loadDelete(id);
    });

    // Hapus data setelah konfirmasi.
    $('#ProsesHapusEmailGateway').on('submit', function (event) {
        event.preventDefault();

        const $button = $('#email_delete_button');
        const buttonHtml = $button.html();

        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menghapus...');

        $.ajax({
            url: '_Page/EmailGateway/ProsesHapus.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                if (response && response.status === 'success') {
                    bootstrap.Modal.getOrCreateInstance(deleteModal).hide();
                    loadEmailGateways();
                    showToast('Email gateway berhasil dihapus.');
                } else {
                    $('#email_delete_error').removeClass('d-none').text(response && response.message ? response.message : 'Email gateway gagal dihapus.');
                }
            },
            error: function () {
                $('#email_delete_error').removeClass('d-none').text('Email gateway gagal dihapus. Periksa koneksi lalu coba lagi.');
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonHtml);
            }
        });
    });

    // Buka modal kirim email uji.
    $(document).on('click', '.email-send', function () {
        const id = $(this).data('id');
        sendModalInstance.show();
        loadSend(id);
    });

    // Kirim email uji.
    $('#ProsesKirimEmailGateway').on('submit', function (event) {
        event.preventDefault();

        const $button = $('#email_send_button');
        const buttonHtml = $button.html();
        const $result = $('#email_send_result');

        $result.empty();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mengirim...');

        $.ajax({
            url: '_Page/EmailGateway/ProsesKirim.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                $button.prop('disabled', false).html(buttonHtml);

                if (response && response.status === 'success') {
                    $result.append($('<div>').addClass('alert alert-success mb-0').text(response.message || 'Email berhasil dikirim.'));
                } else {
                    $result.append($('<div>').addClass('alert alert-danger mb-0').text(response && response.message ? response.message : 'Email gagal dikirim.'));
                }
            },
            error: function () {
                $button.prop('disabled', false).html(buttonHtml);
                $result.append($('<div>').addClass('alert alert-danger mb-0').text('Email gagal dikirim. Periksa koneksi lalu coba lagi.'));
            }
        });
    });

    // Terapkan filter dan kendalikan paging.
    $filter.on('submit', function (event) {
        event.preventDefault();
        $('#email_page_filter').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterEmailGateway')).hide();
        loadEmailGateways();
    });

    $('#email_previous_page').on('click', function () {
        const currentPage = parseInt($('#email_page_filter').val(), 10) || 1;
        $('#email_page_filter').val(Math.max(1, currentPage - 1));
        loadEmailGateways();
    });

    $('#email_next_page').on('click', function () {
        const currentPage = parseInt($('#email_page_filter').val(), 10) || 1;
        $('#email_page_filter').val(currentPage + 1);
        loadEmailGateways();
    });

    loadEmailGateways();
});

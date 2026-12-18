$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    // Tampilkan notifikasi sukses menggunakan Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }

        $('#toastMessage').text(pesan || 'Data permintaan akses berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 3000 }).show();
    }

    // Tampilkan pesan error aman tanpa menyisipkan HTML mentah dari server.
    function tampilkanAlertError(container, pesan) {
        container.empty().append(
            $('<div>').addClass('alert alert-danger mb-0').append(
                $('<small>').text(pesan || 'Terjadi kesalahan pada server.')
            )
        );
    }

    // Muat ulang tabel permintaan akses beserta metadata paginasi.
    function TabelAccountRequest() {
        const prosesFilter = $('#ProsesFilter').serialize();
        const target = $('#tabel_account_request');

        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: '_Page/AccountRequest/TabelAccountRequest.php',
            data: prosesFilter,
            success: function (data) {
                const wrapper = $('<div>').html(data);
                const rowHtml = wrapper.find('tr');
                const firstRow = rowHtml.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);

                if (isNaN(pageCount)) {
                    pageCount = 0;
                }
                if (isNaN(currentPage)) {
                    currentPage = 0;
                }

                target.css('opacity', '0');

                setTimeout(function () {
                    target.html(rowHtml)
                        .addClass('blur-loading')
                        .css('opacity', '1');

                    $('#page_info').text(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) {
                        $('#page_filter').val(currentPage);
                    }
                    $('#previous_page').prop('disabled', currentPage <= 1);
                    $('#next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);

                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 150);
            },
            error: function () {
                target.removeClass('blur-loading').css('opacity', '1');
                target.html('<tr><td colspan="6" class="text-center text-danger py-4">Gagal memuat data permintaan akses.</td></tr>');
            }
        });
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // Pindahkan menu opsi ke body agar tidak terpotong overflow tabel atau card.
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('accountRequestDropdownPlaceholder')) {
            return;
        }

        const placeholder = document.createComment('account-request-dropdown-menu');
        menu.before(placeholder);
        menu.data('accountRequestDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    // Kembalikan menu ke baris tabel setelah dropdown ditutup.
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('accountRequestDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('accountRequestDropdownPlaceholder');

        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('accountRequestDropdownPlaceholder');
    });

    // Muat tabel saat halaman pertama kali dibuka.
    TabelAccountRequest();

    // Paginasi
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelAccountRequest();
    });

    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelAccountRequest();
    });

    // ==============================
    // FILTER DATA
    // ==============================
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#keyword_by').on('change', function () {
        const keywordBy = $(this).val();
        $.ajax({
            type: 'POST',
            url: '_Page/AccountRequest/FormFilter.php',
            data: { keyword_by: keywordBy },
            success: function (data) {
                $('#FormFilter').html(data);
            },
            error: function () {
                $('#FormFilter').html('<input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari permintaan akses...">');
            }
        });
    });

    $('#ProsesFilter').on('submit', function (e) {
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelAccountRequest();
    });

    // ==============================
    // DETAIL PERMINTAAN AKSES
    // ==============================
    $(document).on('click', '.modal_detail', function (e) {
        e.preventDefault();
        const idAccountRequest = $(this).data('id');

        $('#ModalDetail').modal('show');
        $('#FormDetail').html('<div class="text-muted py-2">Memuat detail...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/AccountRequest/FormDetail.php',
            data: { id_account_request: idAccountRequest },
            success: function (data) {
                $('#FormDetail').html(data);
            },
            error: function () {
                tampilkanAlertError($('#FormDetail'), 'Gagal memuat detail permintaan akses.');
            }
        });
    });

    // ==============================
    // TERIMA / TOLAK PERMINTAAN AKSES
    // ==============================
    $('#ModalKeputusan').on('hidden.bs.modal', function () {
        $('#NotifikasiKeputusan').empty();
    });

    $(document).on('click', '.modal_keputusan', function (e) {
        e.preventDefault();
        const idAccountRequest = $(this).data('id');

        $('#NotifikasiKeputusan').empty();
        $('#ModalKeputusan').modal('show');
        $('#FormKeputusan').html('<div class="text-muted py-2">Memuat form keputusan...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/AccountRequest/FormKeputusan.php',
            data: { id_account_request: idAccountRequest },
            success: function (data) {
                $('#FormKeputusan').html(data);
            },
            error: function () {
                tampilkanAlertError($('#FormKeputusan'), 'Gagal memuat form keputusan permintaan akses.');
            }
        });
    });

    $(document).on('change', '#status_keputusan', function () {
        const statusVal = $(this).val();
        const wrapLevel = $('#wrap_level_keputusan');
        const levelSelect = $('#id_account_level_keputusan');
        const wrapKeterangan = $('#wrap_keterangan_keputusan');
        const textarea = $('#keterangan_keputusan');

        if (statusVal === 'Diterima') {
            wrapLevel.removeClass('d-none');
            levelSelect.prop('required', true).focus();
            wrapKeterangan.addClass('d-none');
            textarea.prop('required', false).val('');
        } else if (statusVal === 'Ditolak') {
            wrapKeterangan.removeClass('d-none');
            textarea.prop('required', true).focus();
            wrapLevel.addClass('d-none');
            levelSelect.prop('required', false).val('');
        } else {
            wrapLevel.addClass('d-none');
            levelSelect.prop('required', false).val('');
            wrapKeterangan.addClass('d-none');
            textarea.prop('required', false).val('');
        }
    });

    $(document).on('submit', '#ProsesKeputusan', function (e) {
        e.preventDefault();

        const button = $('#ButtonKeputusan');
        const modal = $('#ModalKeputusan');
        const notifikasi = $('#NotifikasiKeputusan');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Memproses...');

        $.ajax({
            url: '_Page/AccountRequest/ProsesKeputusan.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Keputusan permintaan akses berhasil diproses.');
                    TabelAccountRequest();
                } else {
                    tampilkanAlertError(notifikasi, response.message || 'Gagal memproses keputusan.');
                }
            },
            error: function () {
                tampilkanAlertError(notifikasi, 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ==============================
    // EDIT PERMINTAAN AKSES
    // ==============================
    $('#ModalEdit').on('hidden.bs.modal', function () {
        $('#NotifikasiEdit').empty();
    });

    $(document).on('click', '.modal_edit', function (e) {
        e.preventDefault();
        const idAccountRequest = $(this).data('id');

        $('#NotifikasiEdit').empty();
        $('#ModalEdit').modal('show');
        $('#FormEdit').html('<div class="text-muted py-2">Memuat form edit...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/AccountRequest/FormEdit.php',
            data: { id_account_request: idAccountRequest },
            success: function (data) {
                $('#FormEdit').html(data);
            },
            error: function () {
                tampilkanAlertError($('#FormEdit'), 'Gagal memuat form edit permintaan akses.');
            }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();

        const button = $('#ButtonEdit');
        const modal = $('#ModalEdit');
        const notifikasi = $('#NotifikasiEdit');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/AccountRequest/ProsesEdit.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Data permintaan akses berhasil diperbarui.');
                    TabelAccountRequest();
                } else {
                    tampilkanAlertError(notifikasi, response.message || 'Gagal memperbarui data.');
                }
            },
            error: function () {
                tampilkanAlertError(notifikasi, 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ==============================
    // HAPUS PERMINTAAN AKSES
    // ==============================
    $('#ModalHapus').on('hidden.bs.modal', function () {
        $('#NotifikasiHapus').empty();
    });

    $(document).on('click', '.modal_hapus', function (e) {
        e.preventDefault();
        const idAccountRequest = $(this).data('id');

        $('#NotifikasiHapus').empty();
        $('#ModalHapus').modal('show');
        $('#FormHapus').html('<div class="text-muted py-2">Memuat data...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/AccountRequest/FormHapus.php',
            data: { id_account_request: idAccountRequest },
            success: function (data) {
                $('#FormHapus').html(data);
            },
            error: function () {
                tampilkanAlertError($('#FormHapus'), 'Gagal memuat data penghapusan.');
            }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();

        const button = $('#ButtonHapus');
        const modal = $('#ModalHapus');
        const notifikasi = $('#NotifikasiHapus');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/AccountRequest/ProsesHapus.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Data permintaan akses berhasil dihapus.');
                    TabelAccountRequest();
                } else {
                    tampilkanAlertError(notifikasi, response.message || 'Gagal menghapus data.');
                }
            },
            error: function () {
                tampilkanAlertError(notifikasi, 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ==============================
    // EXPORT PERMINTAAN AKSES
    // ==============================
    $('#ModalDownload').on('show.bs.modal', function () {
        const totalTarget = $('#total_data_export');
        totalTarget.text('...');

        $.ajax({
            url: '_Page/AccountRequest/CountExport.php',
            type: 'GET',
            dataType: 'json',
            cache: false,
            success: function (response) {
                if (response && response.status === 'success') {
                    totalTarget.text(response.formatted || response.total || '0');
                }
            },
            error: function () {
                totalTarget.text('-');
            }
        });
    });
});

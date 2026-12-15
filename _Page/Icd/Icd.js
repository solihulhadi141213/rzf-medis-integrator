$(document).ready(function () {
    // ---------- Notifikasi ----------
    function tampilkanToastIcd(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan || 'Referensi ICD berhasil diproses.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    function tampilkanErrorIcd(target, pesan) {
        target.removeClass('d-none').addClass('alert-danger').text(pesan);
    }

    function pesanErrorRequest(xhr, pesanDefault) {
        return xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : pesanDefault;
    }

    // ---------- Tabel dan paginasi ----------
    function tabelIcd() {
        const target = $('#tabel_icd');
        target.addClass('blur-loading');

        $.ajax({
            url: '_Page/Icd/TabelIcd.php',
            type: 'POST',
            data: $('#FormFilterIcd').serialize(),
            success: function (data) {
                const wrapper = $('<div>').html(data);
                const rows = wrapper.find('tr');
                const firstRow = rows.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                pageCount = isNaN(pageCount) ? 0 : pageCount;
                currentPage = isNaN(currentPage) ? 0 : currentPage;

                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rows).css('opacity', '1');
                    $('#icd_page_filter').val(currentPage || 1);
                    $('#icd_page_info').text(currentPage + ' / ' + pageCount);
                    $('#icd_previous_page').prop('disabled', currentPage <= 1);
                    $('#icd_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 100);
            },
            error: function () {
                target.removeClass('blur-loading').html(
                    $('<tr>').append($('<td>').attr('colspan', 6).addClass('text-center text-danger py-4').text('Gagal memuat data ICD.'))
                );
            }
        });
    }

    // ---------- Dropdown pada tabel ----------
    $(document).on('show.bs.dropdown', '#ViewIcd .app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('icdDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('icd-dropdown-menu');
        menu.before(placeholder);
        menu.data('icdDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '#ViewIcd .app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('icdDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('icdDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('icdDropdownPlaceholder');
    });

    // ---------- Filter dan paging ----------
    $('#FormFilterIcd').on('submit', function (event) {
        event.preventDefault();
        $('#icd_page_filter').val('1');
        $('#ModalFilterIcd').modal('hide');
        tabelIcd();
    });

    $('#icd_previous_page').on('click', function () {
        const page = parseInt($('#icd_page_filter').val(), 10);
        if (page > 1) {
            $('#icd_page_filter').val(page - 1);
            tabelIcd();
        }
    });

    $('#icd_next_page').on('click', function () {
        const page = parseInt($('#icd_page_filter').val(), 10);
        $('#icd_page_filter').val((isNaN(page) ? 1 : page) + 1);
        tabelIcd();
    });

    // ---------- Tambah ICD ----------
    $('#ModalTambahIcd').on('shown.bs.modal', function () {
        $('#FormTambahIcd')[0].reset();
        $('#icd_add_error').addClass('d-none').text('');
        $('#icd_add_kode').trigger('focus');
    });

    $('#FormTambahIcd').on('submit', function (event) {
        event.preventDefault();
        const form = $(this);
        const button = $('#icd_add_submit');
        const original = button.html();
        const errorBox = $('#icd_add_error');
        errorBox.addClass('d-none').text('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');

        $.ajax({
            url: '_Page/Icd/ProsesTambahIcd.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#ModalTambahIcd').modal('hide');
                    tampilkanToastIcd(response.message);
                    $('#icd_page_filter').val('1');
                    tabelIcd();
                } else {
                    tampilkanErrorIcd(errorBox, response.message);
                }
            },
            error: function (xhr) {
                tampilkanErrorIcd(errorBox, pesanErrorRequest(xhr, 'Gagal menyimpan referensi ICD.'));
            },
            complete: function () {
                button.prop('disabled', false).html(original);
            }
        });
    });

    // ---------- Detail ICD ----------
    $(document).on('click', '.icd-detail', function () {
        const id = parseInt($(this).attr('data-id'), 10);
        const body = $('#icd_detail_body');
        body.html('<div class="text-center text-muted">Memuat detail...</div>');
        $('#ModalDetailIcd').modal('show');

        $.ajax({
            url: '_Page/Icd/FormIcd.php',
            type: 'GET',
            data: { mode: 'detail', id: id },
            success: function (data) {
                body.html(data);
            },
            error: function () {
                body.html('<div class="alert alert-danger mb-0">Gagal memuat detail ICD.</div>');
            }
        });
    });

    // ---------- Edit ICD ----------
    $(document).on('click', '.icd-edit', function () {
        const id = parseInt($(this).attr('data-id'), 10);
        const body = $('#icd_edit_body');
        const submit = $('#icd_edit_submit');
        submit.prop('disabled', true);
        body.html('<div class="text-center text-muted">Memuat formulir...</div>');
        $('#ModalEditIcd').modal('show');

        $.ajax({
            url: '_Page/Icd/FormIcd.php',
            type: 'GET',
            data: { mode: 'edit', id: id },
            success: function (data) {
                body.html(data);
                submit.prop('disabled', false);
            },
            error: function () {
                body.html('<div class="alert alert-danger mb-0">Gagal memuat formulir edit ICD.</div>');
            }
        });
    });

    $(document).on('submit', '#FormEditIcd', function (event) {
        event.preventDefault();
        const form = $(this);
        const button = $('#icd_edit_submit');
        const original = button.html();
        const errorBox = $('#icd_edit_error');
        errorBox.addClass('d-none').text('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');

        $.ajax({
            url: '_Page/Icd/ProsesEditIcd.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#ModalEditIcd').modal('hide');
                    tampilkanToastIcd(response.message);
                    tabelIcd();
                } else {
                    tampilkanErrorIcd(errorBox, response.message);
                }
            },
            error: function (xhr) {
                tampilkanErrorIcd(errorBox, pesanErrorRequest(xhr, 'Gagal memperbarui referensi ICD.'));
            },
            complete: function () {
                button.prop('disabled', false).html(original);
            }
        });
    });

    // ---------- Hapus ICD ----------
    $(document).on('click', '.icd-delete', function () {
        const id = parseInt($(this).attr('data-id'), 10);
        const detail = $('#icd_delete_detail');
        const submit = $('#icd_delete_submit');
        $('#icd_delete_id').val(id);
        $('#icd_delete_error').addClass('d-none').text('');
        submit.prop('disabled', true);
        detail.html('<div class="text-center text-muted">Memuat data...</div>');
        $('#ModalHapusIcd').modal('show');

        $.ajax({
            url: '_Page/Icd/FormIcd.php',
            type: 'GET',
            data: { mode: 'delete', id: id },
            success: function (data) {
                detail.html(data);
                submit.prop('disabled', false);
            },
            error: function () {
                detail.html('<div class="alert alert-danger mb-0">Gagal memuat data ICD.</div>');
            }
        });
    });

    $('#FormHapusIcd').on('submit', function (event) {
        event.preventDefault();
        const button = $('#icd_delete_submit');
        const original = button.html();
        const errorBox = $('#icd_delete_error');
        errorBox.addClass('d-none').text('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');

        $.ajax({
            url: '_Page/Icd/ProsesHapusIcd.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#ModalHapusIcd').modal('hide');
                    tampilkanToastIcd(response.message);
                    $('#icd_page_filter').val('1');
                    tabelIcd();
                } else {
                    tampilkanErrorIcd(errorBox, response.message);
                }
            },
            error: function (xhr) {
                tampilkanErrorIcd(errorBox, pesanErrorRequest(xhr, 'Gagal menghapus referensi ICD.'));
            },
            complete: function () {
                button.prop('disabled', false).html(original);
            }
        });
    });

    // ---------- Export ----------
    $('#ModalExportIcd').on('show.bs.modal', function () {
        $('#icd_export_count').text('Menghitung...');
        $('#icd_export_error').addClass('d-none').text('');
        $.ajax({
            url: '_Page/Icd/InfoExportIcd.php',
            type: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#icd_export_count').text(response.count);
                } else {
                    tampilkanErrorIcd($('#icd_export_error'), response.message);
                }
            },
            error: function (xhr) {
                tampilkanErrorIcd($('#icd_export_error'), pesanErrorRequest(xhr, 'Gagal menghitung baris data ICD.'));
            }
        });
    });

    // ---------- Dropzone import ----------
    $(document).on('click', '.icd-dropzone', function () {
        $('#' + $(this).attr('data-icd-dropzone')).trigger('click');
    });

    $(document).on('keydown', '.icd-dropzone', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            $(this).trigger('click');
        }
    });

    $(document).on('dragover', '.icd-dropzone', function (event) {
        event.preventDefault();
        $(this).addClass('drag-over');
    });

    $(document).on('dragleave', '.icd-dropzone', function () {
        $(this).removeClass('drag-over');
    });

    $(document).on('drop', '.icd-dropzone', function (event) {
        event.preventDefault();
        $(this).removeClass('drag-over');
        const input = $('#' + $(this).attr('data-icd-dropzone')).get(0);
        if (event.originalEvent.dataTransfer.files.length > 0) {
            input.files = event.originalEvent.dataTransfer.files;
            $('#icd_import_filename').text(event.originalEvent.dataTransfer.files[0].name);
        }
    });

    $('#icd_import_file').on('change', function () {
        $('#icd_import_filename').text(this.files.length > 0 ? this.files[0].name : 'Belum ada file dipilih');
    });

    $('#ModalImportIcd').on('show.bs.modal', function () {
        $('#FormImportIcd')[0].reset();
        $('#icd_import_filename').text('Belum ada file dipilih');
        $('#icd_import_error').addClass('d-none').text('');
        $('#icd_import_results').empty();
    });

    $('#FormImportIcd').on('submit', function (event) {
        event.preventDefault();
        const form = this;
        const button = $('#icd_import_submit');
        const original = button.html();
        const errorBox = $('#icd_import_error');
        const resultsBox = $('#icd_import_results');
        errorBox.addClass('d-none').text('');
        resultsBox.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');

        $.ajax({
            url: '_Page/Icd/ProsesImportIcd.php',
            type: 'POST',
            data: new FormData(form),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanErrorIcd(errorBox, response.message);
                    return;
                }

                resultsBox.append($('<div>').addClass('alert alert-info').text(response.message));
                if (response.results && response.results.length > 0) {
                    const table = $('<table>').addClass('table table-sm mb-0');
                    table.append($('<thead>').append($('<tr>')
                        .append($('<th>').text('Baris'))
                        .append($('<th>').text('Status'))
                        .append($('<th>').text('Keterangan'))));
                    const body = $('<tbody>');
                    $.each(response.results, function (index, result) {
                        body.append($('<tr>')
                            .append($('<td>').text(result.row))
                            .append($('<td>').text(result.status === 'success' ? 'Berhasil' : 'Gagal'))
                            .append($('<td>').text(result.message)));
                    });
                    resultsBox.append($('<div>').addClass('table-responsive').append(table.append(body)));
                }

                $('#icd_page_filter').val('1');
                tabelIcd();
            },
            error: function (xhr) {
                tampilkanErrorIcd(errorBox, pesanErrorRequest(xhr, 'Gagal mengimpor data ICD.'));
            },
            complete: function () {
                button.prop('disabled', false).html(original);
            }
        });
    });

    // ---------- Inisialisasi ----------
    tabelIcd();
});

$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/ImunisasiReference/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
    const DROPZONE_TEXT = 'Seret file Excel ke sini atau klik untuk memilih';
    const MAX_IMPORT_BYTES = 2 * 1024 * 1024;

    // Tampilkan notifikasi Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data referensi imunisasi berhasil diperbarui.');
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: 2500 }).show();
    }

    // Tampilkan alert aman (teks).
    function tampilkanAlert(container, pesan, kelas) {
        container.empty().append(
            $('<div>').addClass('alert mb-0 ' + (kelas || 'alert-danger')).append($('<small>').text(pesan || 'Terjadi kesalahan pada server.'))
        );
    }

    // Kirim form proses berbasis JSON dengan pola tombol loading dan notifikasi yang konsisten.
    function kirimForm(options) {
        const button = options.button;
        const buttonText = button.html();
        options.notifikasi.empty();
        button.prop('disabled', true).html(LOADING_BUTTON);

        $.ajax({
            url: BASE_URL + options.url,
            type: 'POST',
            data: options.data,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    options.onSuccess(response);
                } else {
                    tampilkanAlert(options.notifikasi, response.message);
                }
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                tampilkanAlert(options.notifikasi, json.message || 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.html(buttonText);
                if (typeof options.onComplete === 'function') {
                    options.onComplete();
                } else {
                    button.prop('disabled', false);
                }
            }
        });
    }

    // Muat fragmen HTML ke dalam container dengan penanganan gagal.
    function muatFragmen(container, url, data, pesanGagal, onDone) {
        container.html('<div class="text-muted py-2">Memuat data...</div>');
        $.ajax({
            type: 'POST',
            url: BASE_URL + url,
            data: data,
            success: function (html) {
                container.html(html);
                if (typeof onDone === 'function') {
                    onDone();
                }
            },
            error: function (xhr) {
                if (xhr && typeof xhr.responseText === 'string' && xhr.responseText.indexOf('alert') !== -1) {
                    container.html(xhr.responseText);
                } else {
                    tampilkanAlert(container, pesanGagal);
                }
            }
        });
    }

    // Muat ulang tabel referensi imunisasi beserta metadata paginasi.
    function TabelImunisasiReference() {
        const target = $('#tabel_imunisasi_reference');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelImunisasiReference.php',
            data: $('#ProsesFilter').serialize(),
            success: function (data) {
                const rowHtml = $('<div>').html(data).find('tr');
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
                    target.html(rowHtml).css('opacity', '1');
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
                target.removeClass('blur-loading').html('<tr><td colspan="7" class="text-center text-danger">Gagal memuat data referensi imunisasi.</td></tr>');
            }
        });
    }

    // Reset dropzone import ke kondisi awal.
    function resetDropzone() {
        $('#file_imunisasi_reference').val('');
        $('#DropzoneTextImunisasiReference').text(DROPZONE_TEXT);
        $('#DropzoneImunisasiReference').removeClass('drag-over');
    }

    // Pilih file import (dari klik atau seret) dan tampilkan namanya.
    function pilihFileImport(file) {
        const notifikasi = $('#NotifikasiImport');
        notifikasi.empty();
        if (!file) {
            resetDropzone();
            return;
        }
        if (file.size > MAX_IMPORT_BYTES) {
            resetDropzone();
            tampilkanAlert(notifikasi, 'Ukuran file melebihi 2 MB. Bagi (split) data menjadi beberapa file.');
            return;
        }
        $('#DropzoneTextImunisasiReference').text(file.name);
    }

    // Buka modal aksi (Hapus Soft, Hapus Hard, Pulihkan) dan muat konfirmasinya.
    function bukaModalAksi(modalId, mode, id) {
        const modal = $(modalId);
        const form = modal.find('form');
        const button = form.find('.imunisasi-reference-action-button');
        form.find('.imunisasi-reference-action-notice').empty();
        button.prop('disabled', true);
        modal.modal('show');
        muatFragmen(form.find('.imunisasi-reference-action-body'), 'FormHapusImunisasiReference.php', { id_imunisasi_referensi: id, mode: mode }, 'Gagal memuat konfirmasi.', function () {
            button.prop('disabled', form.find('.imunisasi-reference-action-state').attr('data-ready') !== '1');
        });
    }

    // ====================================================================
    // DROPDOWN OPSI TABEL (dipindah ke body agar tidak terpotong tabel)
    // ====================================================================
    $(document).on('show.bs.dropdown', '#tabel_imunisasi_reference .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('imunisasiReferencePlaceholder')) {
            return;
        }
        const placeholder = document.createComment('imunisasi-reference-dropdown-menu');
        menu.before(placeholder);
        menu.data('imunisasiReferencePlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '#tabel_imunisasi_reference .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('imunisasiReferencePlaceholder');
        }).first();
        const placeholder = menu.data('imunisasiReferencePlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('imunisasiReferencePlaceholder');
    });

    // ====================================================================
    // TABEL, FILTER, PAGING
    // ====================================================================
    TabelImunisasiReference();

    $('#next_page').on('click', function () {
        $('#page_filter').val((parseInt($('#page_filter').val(), 10) || 1) + 1);
        TabelImunisasiReference();
    });

    $('#previous_page').on('click', function () {
        $('#page_filter').val(Math.max(1, (parseInt($('#page_filter').val(), 10) || 1) - 1));
        TabelImunisasiReference();
    });

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword').trigger('focus');
    });

    $('#ProsesFilter').on('submit', function (e) {
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelImunisasiReference();
    });

    // ====================================================================
    // EXPORT
    // ====================================================================
    $('#ModalExport').on('show.bs.modal', function () {
        $('#ExportTotalImunisasiReference').text('...');
        $('#NotifikasiExport').empty();
        $('#ButtonExport').prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'CountExport.php',
            dataType: 'json',
            success: function (response) {
                const total = response && response.status === 'success' ? parseInt(response.total, 10) || 0 : 0;
                $('#ExportTotalImunisasiReference').text(total.toLocaleString('id-ID'));
                $('#ButtonExport').prop('disabled', total < 1);
                if (total < 1) {
                    tampilkanAlert($('#NotifikasiExport'), 'Belum ada data untuk diekspor.', 'alert-secondary');
                }
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                $('#ExportTotalImunisasiReference').text('0');
                tampilkanAlert($('#NotifikasiExport'), json.message || 'Jumlah data tidak dapat dihitung.');
            }
        });
    });

    $('#ButtonExport').on('click', function () {
        window.open(BASE_URL + 'ProsesExportImunisasiReference.php', '_blank');
        $('#ModalExport').modal('hide');
    });

    // ====================================================================
    // IMPORT
    // ====================================================================
    $('#ModalImport').on('show.bs.modal', function () {
        $('#NotifikasiImport').empty();
        resetDropzone();
    });

    $('#DropzoneImunisasiReference').on('click', function () {
        $('#file_imunisasi_reference').trigger('click');
    }).on('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $('#file_imunisasi_reference').trigger('click');
        }
    }).on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('drag-over');
    }).on('dragleave', function (e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
    }).on('drop', function (e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
        const files = e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.files : null;
        if (files && files.length) {
            const transfer = new DataTransfer();
            transfer.items.add(files[0]);
            document.getElementById('file_imunisasi_reference').files = transfer.files;
            pilihFileImport(files[0]);
        }
    });

    $('#file_imunisasi_reference').on('change', function () {
        pilihFileImport(this.files && this.files.length ? this.files[0] : null);
    });

    $('#ProsesImport').on('submit', function (e) {
        e.preventDefault();
        const notifikasi = $('#NotifikasiImport');
        const fileInput = document.getElementById('file_imunisasi_reference');
        if (!fileInput.files || !fileInput.files.length) {
            tampilkanAlert(notifikasi, 'Pilih file Excel terlebih dahulu.');
            return;
        }
        kirimForm({
            url: 'ProsesImportImunisasiReference.php',
            data: new FormData(this),
            button: $('#ButtonImport'),
            notifikasi: notifikasi,
            onSuccess: function (response) {
                const summary = response.summary || { success: 0, failed: 0 };
                notifikasi.empty().append(
                    $('<div>').addClass('alert mb-2 ' + (summary.failed > 0 ? 'alert-warning' : 'alert-success')).append($('<small>').text(response.message))
                );
                if (Array.isArray(response.results) && response.results.length) {
                    const tbody = $('<tbody>');
                    response.results.forEach(function (result) {
                        const berhasil = result.status === 'success';
                        tbody.append(
                            $('<tr>').append(
                                $('<td>').addClass('text-center').text(result.row),
                                $('<td>').text(result.name || '-'),
                                $('<td>').addClass(berhasil ? 'text-success' : 'text-danger').text(berhasil ? 'Berhasil' : 'Gagal'),
                                $('<td>').text(result.message || '-')
                            )
                        );
                    });
                    notifikasi.append(
                        $('<div>').addClass('table-responsive').append(
                            $('<table>').addClass('table table-sm mb-0 small').append(
                                '<thead><tr><th class="text-center">Baris</th><th>Nama Vaksin</th><th>Status</th><th>Keterangan</th></tr></thead>',
                                tbody
                            )
                        )
                    );
                }
                resetDropzone();
                if (summary.success > 0) {
                    $('#page_filter').val('1');
                    TabelImunisasiReference();
                }
            }
        });
    });

    // ====================================================================
    // TAMBAH
    // ====================================================================
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#nama_vaksin_tambah').trigger('focus');
    });

    $('#ProsesTambah').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        kirimForm({
            url: 'ProsesTambahImunisasiReference.php',
            data: new FormData(form),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                form.reset();
                $('#ModalTambah').modal('hide');
                tampilkanToastSukses(response.message);
                $('#page_filter').val('1');
                TabelImunisasiReference();
            }
        });
    });

    // ====================================================================
    // DETAIL
    // ====================================================================
    $(document).on('click', '.modal_detail', function () {
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailImunisasiReference.php', { id_imunisasi_referensi: $(this).data('id') }, 'Gagal memuat detail data.');
    });

    // ====================================================================
    // EDIT
    // ====================================================================
    $(document).on('click', '.modal_edit', function () {
        const button = $('#ButtonEdit');
        $('#NotifikasiEdit').empty();
        button.prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEditImunisasiReference.php', { id_imunisasi_referensi: $(this).data('id') }, 'Gagal memuat form edit.', function () {
            button.prop('disabled', $('#FormEdit').find('input[name="id_imunisasi_referensi"]').length === 0);
        });
    });

    $('#ProsesEdit').on('submit', function (e) {
        e.preventDefault();
        kirimForm({
            url: 'ProsesEditImunisasiReference.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanToastSukses(response.message);
                TabelImunisasiReference();
            }
        });
    });

    // ====================================================================
    // HAPUS (SOFT / HARD) DAN PULIHKAN
    // ====================================================================
    $(document).on('click', '.modal_hapus', function () {
        const mode = $(this).data('mode') === 'hard' ? 'hard' : 'soft';
        bukaModalAksi(mode === 'hard' ? '#ModalHapusHard' : '#ModalHapusSoft', mode, $(this).data('id'));
    });

    $(document).on('click', '.modal_pulihkan', function () {
        bukaModalAksi('#ModalPulihkan', 'restore', $(this).data('id'));
    });

    $('.imunisasi-reference-action-form').on('submit', function (e) {
        e.preventDefault();
        const form = $(this);
        const modal = form.closest('.modal');
        let berhasil = false;
        kirimForm({
            url: form.data('url'),
            data: new FormData(this),
            button: form.find('.imunisasi-reference-action-button'),
            notifikasi: form.find('.imunisasi-reference-action-notice'),
            onSuccess: function (response) {
                berhasil = true;
                modal.modal('hide');
                tampilkanToastSukses(response.message);
                TabelImunisasiReference();
            },
            onComplete: function () {
                form.find('.imunisasi-reference-action-button').prop('disabled', berhasil);
            }
        });
    });
});

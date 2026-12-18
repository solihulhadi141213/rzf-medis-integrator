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

        $('#toastMessage').text(pesan || 'Data referensi medication form berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Tampilkan pesan error aman tanpa menyisipkan HTML mentah dari server.
    function tampilkanAlertError(container, pesan) {
        container.empty().append(
            $('<div>').addClass('alert alert-danger mb-0').append(
                $('<small>').text(pesan || 'Terjadi kesalahan pada server.')
            )
        );
    }

    // Inisialisasi Select2 kategori sediaan (10 kategori distinct + dukungan input kategori baru).
    function initializeCategorySelect2($select, $dropdownParent) {
        if (!$select.length || typeof $.fn.select2 !== 'function') {
            return;
        }

        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $dropdownParent,
            placeholder: 'Pilih atau ketik kategori...',
            allowClear: true,
            tags: true,
            ajax: {
                url: '_Page/MedicationForm/Select2Category.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term || ''
                    };
                },
                processResults: function (data) {
                    return {
                        results: Array.isArray(data.results) ? data.results : []
                    };
                },
                cache: true
            }
        });
    }

    // Muat ulang tabel referensi medication form beserta metadata paginasi.
    function TabelMedicationForm() {
        const prosesFilter = $('#ProsesFilter').serialize();
        const target = $('#tabel_medication_form');

        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: '_Page/MedicationForm/TabelMedicationForm.php',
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
                target.html('<tr><td colspan="6" class="text-center text-danger py-4">Gagal memuat data referensi medication form.</td></tr>');
            }
        });
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // Pindahkan menu opsi ke body agar tidak terpotong overflow tabel atau card.
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('medicationFormDropdownPlaceholder')) {
            return;
        }

        const placeholder = document.createComment('medication-form-dropdown-menu');
        menu.before(placeholder);
        menu.data('medicationFormDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    // Kembalikan menu ke baris tabel setelah dropdown ditutup.
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('medicationFormDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('medicationFormDropdownPlaceholder');

        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('medicationFormDropdownPlaceholder');
    });

    // Inisialisasi Select2 untuk modal tambah dan muat tabel awal.
    initializeCategorySelect2($('#medicationFormCategory'), $('#ModalTambah'));
    TabelMedicationForm();

    // Paginasi
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelMedicationForm();
    });

    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelMedicationForm();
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
            url: '_Page/MedicationForm/FormFilter.php',
            data: { keyword_by: keywordBy },
            success: function (data) {
                $('#FormFilter').html(data);
            },
            error: function () {
                $('#FormFilter').html('<input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data sediaan...">');
            }
        });
    });

    $('#ProsesFilter').on('submit', function (e) {
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelMedicationForm();
    });

    // ==============================
    // TAMBAH REFERENSI MEDICATION FORM
    // ==============================
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#NotifikasiTambah').empty();
        $('#medicationFormName').focus();
    });

    $('#ModalTambah').on('hidden.bs.modal', function () {
        $('#NotifikasiTambah').empty();
    });

    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();

        const button = $('#ButtonTambah');
        const modal = $('#ModalTambah');
        const notifikasi = $('#NotifikasiTambah');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/MedicationForm/ProsesTambah.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    $('#ProsesTambah')[0].reset();
                    $('#medicationFormCategory').val(null).trigger('change');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi medication form berhasil ditambahkan.');
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val('1');
                    TabelMedicationForm();
                } else {
                    tampilkanAlertError(notifikasi, response.message || 'Gagal menyimpan data.');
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
    // DETAIL REFERENSI MEDICATION FORM
    // ==============================
    $(document).on('click', '.modal_detail', function (e) {
        e.preventDefault();
        const medicationFormId = $(this).data('id');

        $('#ModalDetail').modal('show');
        $('#FormDetail').html('<div class="text-muted py-2">Memuat detail...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/MedicationForm/FormDetail.php',
            data: { medicationFormId: medicationFormId },
            success: function (data) {
                $('#FormDetail').html(data);
            },
            error: function () {
                tampilkanAlertError($('#FormDetail'), 'Gagal memuat detail referensi medication form.');
            }
        });
    });

    // ==============================
    // EDIT REFERENSI MEDICATION FORM
    // ==============================
    $('#ModalEdit').on('hidden.bs.modal', function () {
        $('#NotifikasiEdit').empty();
    });

    $(document).on('click', '.modal_edit', function (e) {
        e.preventDefault();
        const medicationFormId = $(this).data('id');

        $('#NotifikasiEdit').empty();
        $('#ModalEdit').modal('show');
        $('#FormEdit').html('<div class="text-muted py-2">Memuat form edit...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/MedicationForm/FormEdit.php',
            data: { medicationFormId: medicationFormId },
            success: function (data) {
                $('#FormEdit').html(data);
                initializeCategorySelect2($('#medicationFormCategory_edit'), $('#ModalEdit'));
            },
            error: function () {
                tampilkanAlertError($('#FormEdit'), 'Gagal memuat form edit referensi medication form.');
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
            url: '_Page/MedicationForm/ProsesEdit.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi medication form berhasil diperbarui.');
                    TabelMedicationForm();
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
    // HAPUS REFERENSI MEDICATION FORM
    // ==============================
    $('#ModalHapus').on('hidden.bs.modal', function () {
        $('#NotifikasiHapus').empty();
    });

    $(document).on('click', '.modal_hapus', function (e) {
        e.preventDefault();
        const medicationFormId = $(this).data('id');

        $('#NotifikasiHapus').empty();
        $('#ModalHapus').modal('show');
        $('#FormHapus').html('<div class="text-muted py-2">Memuat data...</div>');

        $.ajax({
            type: 'POST',
            url: '_Page/MedicationForm/FormHapus.php',
            data: { medicationFormId: medicationFormId },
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
            url: '_Page/MedicationForm/ProsesHapus.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi medication form berhasil dihapus.');
                    TabelMedicationForm();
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
    // EXPORT REFERENSI MEDICATION FORM
    // ==============================
    $('#ModalDownload').on('show.bs.modal', function () {
        const totalTarget = $('#total_data_export');
        totalTarget.text('...');

        $.ajax({
            url: '_Page/MedicationForm/CountExport.php',
            type: 'GET',
            dataType: 'json',
            cache: false,
            success: function (response) {
                if (response && response.status === 'success') {
                    totalTarget.text((response.formatted || response.total || '0') + ' baris');
                }
            },
            error: function () {
                totalTarget.text('-');
            }
        });
    });

    // ==============================
    // IMPORT REFERENSI MEDICATION FORM
    // ==============================
    $('#ModalUpload').on('hidden.bs.modal', function () {
        $('#NotifikasiUpload').empty();
        $('#ProsesUpload')[0].reset();
        $('#dropzoneTextMedicationForm').text('Seret file Excel ke sini atau klik untuk memilih');
    });

    $(document).on('submit', '#ProsesUpload', function (e) {
        e.preventDefault();

        const button = $('#ButtonUpload');
        const notifikasi = $('#NotifikasiUpload');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/MedicationForm/ProsesUpload.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    const summary = response.summary || { success: 0, failed: 0 };
                    const alertClass = summary.failed > 0 ? 'alert-warning' : 'alert-success';
                    const resultTable = $(
                        '<div class="table-responsive mt-2">' +
                            '<table class="table table-sm table-bordered mb-0">' +
                                '<thead class="table-light"><tr><th>Baris Excel</th><th>Status</th><th>Keterangan</th></tr></thead>' +
                                '<tbody></tbody>' +
                            '</table>' +
                        '</div>'
                    );

                    (response.results || []).forEach(function (result) {
                        const isSuccess = result.status === 'success';
                        const row = $('<tr>');
                        row.append($('<td>').text(result.row));
                        row.append($('<td>').addClass(isSuccess ? 'text-success fw-semibold' : 'text-danger fw-semibold').text(isSuccess ? 'Berhasil' : 'Gagal'));
                        row.append($('<td>').text(result.message || '-'));
                        resultTable.find('tbody').append(row);
                    });

                    notifikasi.append($('<div>').addClass('alert ' + alertClass + ' mb-2').text(response.message || 'Import selesai.'));
                    if (response.results && response.results.length > 0) {
                        notifikasi.append(resultTable);
                    }

                    $('#ProsesUpload')[0].reset();
                    $('#dropzoneTextMedicationForm').text('Seret file Excel ke sini atau klik untuk memilih');
                    TabelMedicationForm();
                } else {
                    tampilkanAlertError(notifikasi, response.message || 'Import gagal.');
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
    // DROPZONE UPLOAD MEDICATION FORM
    // ==============================
    (function () {
        const dropzone = document.getElementById('dropzoneMedicationForm');
        const fileInput = document.getElementById('file_medication_form');
        const dropzoneText = document.getElementById('dropzoneTextMedicationForm');
        const defaultText = 'Seret file Excel ke sini atau klik untuk memilih';

        if (!dropzone || !fileInput || !dropzoneText) {
            return;
        }

        dropzone.addEventListener('click', function () {
            fileInput.click();
        });

        dropzone.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('drag-over');
        });

        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('drag-over');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('drag-over');
            const files = e.dataTransfer.files;
            if (files.length) {
                const dt = new DataTransfer();
                dt.items.add(files[0]);
                fileInput.files = dt.files;
                dropzoneText.textContent = files[0].name;
            }
        });

        fileInput.addEventListener('change', function () {
            if (fileInput.files.length) {
                dropzoneText.textContent = fileInput.files[0].name;
            } else {
                dropzoneText.textContent = defaultText;
            }
        });
    })();
});

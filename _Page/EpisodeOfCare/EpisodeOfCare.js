$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    // Menampilkan notifikasi toast ketika proses berhasil.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan || 'Data referensi episode perawatan berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Menampilkan pesan error pada area notifikasi form memakai elemen DOM.
    function tampilkanNotifError(container, pesan) {
        container.empty().append(
            $('<div class="alert alert-danger mb-0">').append($('<small>').text(pesan || 'Terjadi kesalahan pada server.'))
        );
    }

    // Memuat baris tabel referensi episode perawatan sesuai filter dan paging.
    function TabelEpisodeOfCare() {
        const filter = $('#ProsesFilter').serialize();
        const target = $('#tabel_episode_of_care');
        target.addClass('blur-loading');
        $.ajax({
            type: 'POST',
            url: '_Page/EpisodeOfCare/TabelEpisodeOfCare.php',
            data: filter,
            success: function (data) {
                const wrapper = $('<div>').html(data);
                const rowHtml = wrapper.find('tr');
                const firstRow = rowHtml.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                if (isNaN(pageCount)) { pageCount = 0; }
                if (isNaN(currentPage)) { currentPage = 0; }
                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rowHtml).css('opacity', '1');
                    $('#page_info').html(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) { $('#page_filter').val(currentPage); }
                    $('#previous_page').prop('disabled', currentPage <= 1);
                    $('#next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () { target.removeClass('blur-loading'); }, 200);
                }, 150);
            },
            error: function () {
                target.html(
                    $('<tr>').append(
                        $('<td colspan="6" class="text-center text-danger">').text('Gagal memuat data referensi episode perawatan.')
                    )
                );
                setTimeout(function () { target.removeClass('blur-loading'); }, 200);
            }
        });
    }

    // Konfigurasi AJAX Select2 untuk kategori episode perawatan.
    function select2KategoriAjax() {
        return {
            url: '_Page/EpisodeOfCare/Select2Categories.php',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { keyword: params.term || '', page: params.page || 1 };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;
                const results = data && data.results ? data.results : [];
                const more = data && data.pagination ? data.pagination.more : false;
                return { results: results, pagination: { more: more } };
            },
            cache: true
        };
    }

    // Inisialisasi Select2 kategori episode perawatan (tags/manual entry).
    function initializeKategoriSelect2($select, $dropdownParent) {
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $dropdownParent,
            placeholder: 'Pilih atau ketik kategori episode perawatan...',
            allowClear: true,
            tags: true,
            createTag: function (params) {
                const term = (params.term || '').trim();
                if (term === '') {
                    return null;
                }
                return { id: term, text: term, newTag: true };
            },
            templateResult: function (data) {
                if (data.newTag) {
                    return 'Tambah kategori baru: ' + data.text;
                }
                return data.text;
            },
            ajax: select2KategoriAjax()
        });
    }

    // Membentuk query string untuk proses unduh file ekspor.
    function bukaExportExcel() {
        window.open('_Page/EpisodeOfCare/ProsesExport.php', '_blank');
    }

    // ====================================================================
    // INISIALISASI AWAL
    // ====================================================================
    initializeKategoriSelect2($('#kategori_episode'), $('#kategoriEpisodeSelect2'));
    TabelEpisodeOfCare();

    // ====================================================================
    // EVENT BLOCK: DROPDOWN TABEL
    // ====================================================================
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('episodeDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('episode-dropdown-menu');
        menu.before(placeholder);
        menu.data('episodeDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('episodeDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('episodeDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('episodeDropdownPlaceholder');
    });

    // ====================================================================
    // EVENT BLOCK: PAGING
    // ====================================================================
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10);
        $('#page_filter').val(pageNow + 1);
        TabelEpisodeOfCare();
    });

    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10);
        $('#page_filter').val(pageNow - 1);
        TabelEpisodeOfCare();
    });

    // ====================================================================
    // EVENT BLOCK: FILTER
    // ====================================================================
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#keyword_by').on('change', function () {
        const keywordBy = $(this).val();
        $.ajax({
            type: 'POST',
            url: '_Page/EpisodeOfCare/FormFilter.php',
            data: { keyword_by: keywordBy },
            success: function (data) {
                $('#FormFilter').html(data);
                $('#keyword_form').focus();
            },
            error: function () {
                $('#FormFilter').html('');
            }
        });
    });

    $('#ProsesFilter').on('submit', function (event) {
        event.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelEpisodeOfCare();
    });

    // ====================================================================
    // EVENT BLOCK: EXPORT
    // ====================================================================
    $('#ModalExport').on('show.bs.modal', function () {
        $('#export_total_rows_episode').text('Memuat...');
        $.ajax({
            type: 'POST',
            url: '_Page/EpisodeOfCare/TabelEpisodeOfCare.php',
            data: { page_filter: 1, batas: 10, OrderBy: '', ShortBy: 'DESC', keyword_by: '', keyword: '' },
            success: function (data) {
                const firstRow = $('<div>').html(data).find('tr').first();
                let totalRows = parseInt(firstRow.attr('data-total-rows'), 10);
                if (isNaN(totalRows)) { totalRows = 0; }
                $('#export_total_rows_episode').text(totalRows);
            },
            error: function () {
                $('#export_total_rows_episode').text('0');
            }
        });
    });

    $(document).on('click', '#ButtonExportConfirm', function (event) {
        event.preventDefault();
        $('#ModalExport').modal('hide');
        bukaExportExcel();
    });

    // ====================================================================
    // EVENT BLOCK: TAMBAH DATA
    // ====================================================================
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#kategori_episode').select2('open');
    });

    $(document).on('submit', '#ProsesTambah', function (event) {
        event.preventDefault();
        const button = $('#ButtonTambah');
        const modal = $('#ModalTambah');
        const notifikasi = $('#NotifikasiTambah');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/EpisodeOfCare/ProsesTambah.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.html('');
                    $('#ProsesTambah')[0].reset();
                    $('#kategori_episode').val(null).trigger('change');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi episode perawatan berhasil ditambahkan.');
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val(1);
                    TabelEpisodeOfCare();
                } else {
                    tampilkanNotifError(notifikasi, response.message);
                }
            },
            error: function () {
                tampilkanNotifError(notifikasi, 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ====================================================================
    // EVENT BLOCK: DETAIL DATA
    // ====================================================================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        const id = $(this).data('id');
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('Loading...');
        $.ajax({
            type: 'POST',
            url: '_Page/EpisodeOfCare/FormDetail.php',
            data: { id_episode_of_care_reference: id },
            success: function (data) {
                $('#FormDetail').html(data);
            },
            error: function () {
                $('#FormDetail').empty().append(
                    $('<div class="alert alert-danger">').text('Gagal memuat detail data.')
                );
            }
        });
    });

    // ====================================================================
    // EVENT BLOCK: EDIT DATA
    // ====================================================================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        const id = $(this).data('id');
        $('#ModalEdit').modal('show');
        $('#NotifikasiEdit').html('');
        $('#FormEdit').html('Loading...');
        $.ajax({
            type: 'POST',
            url: '_Page/EpisodeOfCare/FormEdit.php',
            data: { id_episode_of_care_reference: id },
            success: function (data) {
                $('#FormEdit').html(data);
                initializeKategoriSelect2($('#kategori_episode_edit'), $('#kategoriEpisodeSelect2_edit'));
            },
            error: function () {
                $('#FormEdit').empty().append(
                    $('<div class="alert alert-danger">').text('Gagal memuat form edit.')
                );
            }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (event) {
        event.preventDefault();
        const button = $('#ButtonEdit');
        const modal = $('#ModalEdit');
        const notifikasi = $('#NotifikasiEdit');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/EpisodeOfCare/ProsesEdit.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.html('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi episode perawatan berhasil diperbarui.');
                    TabelEpisodeOfCare();
                } else {
                    tampilkanNotifError(notifikasi, response.message);
                }
            },
            error: function () {
                tampilkanNotifError(notifikasi, 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ====================================================================
    // EVENT BLOCK: HAPUS DATA
    // ====================================================================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        const id = $(this).data('id');
        $('#ModalHapus').modal('show');
        $('#NotifikasiHapus').html('');
        $('#FormHapus').html('Loading...');
        $.ajax({
            type: 'POST',
            url: '_Page/EpisodeOfCare/FormHapus.php',
            data: { id_episode_of_care_reference: id },
            success: function (data) {
                $('#FormHapus').html(data);
            },
            error: function () {
                $('#FormHapus').empty().append(
                    $('<div class="alert alert-danger">').text('Gagal memuat form hapus.')
                );
            }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (event) {
        event.preventDefault();
        const button = $('#ButtonHapus');
        const modal = $('#ModalHapus');
        const notifikasi = $('#NotifikasiHapus');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/EpisodeOfCare/ProsesHapus.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.html('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi episode perawatan berhasil dihapus.');
                    TabelEpisodeOfCare();
                } else {
                    tampilkanNotifError(notifikasi, response.message);
                }
            },
            error: function () {
                tampilkanNotifError(notifikasi, 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ====================================================================
    // EVENT BLOCK: DROPZONE IMPORT
    // ====================================================================
    (function () {
        const dropzone = document.getElementById('dropzoneEpisodeOfCare');
        const fileInput = document.getElementById('file_episode');
        const dropzoneText = document.getElementById('dropzoneTextEpisodeOfCare');

        if (!dropzone || !fileInput || !dropzoneText) {
            return;
        }

        dropzone.addEventListener('click', function () {
            fileInput.click();
        });

        dropzone.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                fileInput.click();
            }
        });

        dropzone.addEventListener('dragover', function (event) {
            event.preventDefault();
            dropzone.classList.add('drag-over');
        });

        dropzone.addEventListener('dragleave', function (event) {
            event.preventDefault();
            dropzone.classList.remove('drag-over');
        });

        dropzone.addEventListener('drop', function (event) {
            event.preventDefault();
            dropzone.classList.remove('drag-over');
            const files = event.dataTransfer.files;
            if (files.length) {
                const transfer = new DataTransfer();
                transfer.items.add(files[0]);
                fileInput.files = transfer.files;
                dropzoneText.textContent = files[0].name;
            }
        });

        fileInput.addEventListener('change', function () {
            if (this.files.length) {
                dropzoneText.textContent = this.files[0].name;
            } else {
                dropzoneText.textContent = 'Seret file Excel ke sini atau klik untuk memilih';
            }
        });
    })();

    $('#ModalImport').on('shown.bs.modal', function () {
        $('#NotifikasiImport').empty();
        $('#file_episode').val('');
        $('#dropzoneTextEpisodeOfCare').text('Seret file Excel ke sini atau klik untuk memilih');
        $('#dropzoneEpisodeOfCare').removeClass('drag-over');
    });

    // ====================================================================
    // EVENT BLOCK: IMPORT DATA
    // ====================================================================
    $(document).on('submit', '#ProsesImport', function (event) {
        event.preventDefault();
        const button = $('#ButtonImportConfirm');
        const notifikasi = $('#NotifikasiImport');
        const buttonText = button.html();
        const formData = new FormData(this);

        notifikasi.empty();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/EpisodeOfCare/ProsesImport.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status === 'success') {
                    const summary = response.summary || { success: 0, failed: 0 };
                    const alertClass = summary.failed > 0 ? 'alert-warning' : 'alert-success';
                    notifikasi.append($('<div class="alert ' + alertClass + ' mb-2">').text(response.message));

                    if (response.results && response.results.length > 0) {
                        const table = $('<table class="table table-sm mb-0">');
                        table.append(
                            $('<thead>').append(
                                $('<tr>').append(
                                    $('<th style="width:80px">').text('Baris'),
                                    $('<th style="width:90px">').text('Status'),
                                    $('<th>').text('Keterangan')
                                )
                            )
                        );
                        const tbody = $('<tbody>');
                        response.results.forEach(function (result) {
                            const isSuccess = result.status === 'success';
                            tbody.append(
                                $('<tr>').append(
                                    $('<td>').text(result.row),
                                    $('<td class="' + (isSuccess ? 'text-success' : 'text-danger') + '">').text(isSuccess ? 'Berhasil' : 'Gagal'),
                                    $('<td>').text(result.message || '-')
                                )
                            );
                        });
                        table.append(tbody);
                        notifikasi.append($('<div class="table-responsive mt-2">').append(table));
                    }

                    $('#ProsesImport')[0].reset();
                    $('#dropzoneTextEpisodeOfCare').text('Seret file Excel ke sini atau klik untuk memilih');
                    $('#dropzoneEpisodeOfCare').removeClass('drag-over');
                    TabelEpisodeOfCare();
                } else {
                    notifikasi.append($('<div class="alert alert-danger mb-0">').text(response.message || 'Import gagal.'));
                }
            },
            error: function (xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : (xhr.status === 0 ? 'Tidak dapat menghubungi server.' : 'Server mengembalikan respons import yang tidak valid.');
                notifikasi.empty().append($('<div class="alert alert-danger mb-0">').text(message));
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });
});

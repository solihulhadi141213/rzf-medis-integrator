$(document).ready(function() {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    function tampilkanToastSukses(pesan) {
        var toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(pesan || 'Data body site berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    function TabelBodySite() {
        var ProsesFilter = $('#ProsesFilter').serialize();
        let target = $('#tabel_body_site');
        target.addClass('blur-loading');
        $.ajax({
            type   : 'POST',
            url    : '_Page/BodySite/TabelBodySite.php',
            data   : ProsesFilter,
            success: function(data) {
                let wrapper     = $('<div>').html(data);
                let rowHtml     = wrapper.find('tr');
                let firstRow    = rowHtml.first();
                let pageCount   = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                if (isNaN(pageCount)) { pageCount = 0; }
                if (isNaN(currentPage)) { currentPage = 0; }
                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rowHtml).addClass('blur-loading').css('opacity', '1');
                    $('#page_info').html(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) { $('#page_filter').val(currentPage); }
                    $('#previous_page').prop('disabled', currentPage <= 1);
                    $('#next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () { target.removeClass('blur-loading'); }, 200);
                }, 150);
            }
        });
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('bodySiteDropdownPlaceholder')) return;
        var placeholder = document.createComment('body-site-dropdown-menu');
        menu.before(placeholder);
        menu.data('bodySiteDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('bodySiteDropdownPlaceholder');
        }).first();
        var placeholder = menu.data('bodySiteDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('bodySiteDropdownPlaceholder');
    });

    TabelBodySite();

    $(document).on('click', '#next_page', function() {
        var page_now = parseInt($('#page_filter').val(), 10);
        var next_page = page_now + 1;
        $('#page_filter').val(next_page);
        TabelBodySite();
    });
    $(document).on('click', '#previous_page', function() {
        var page_now = parseInt($('#page_filter').val(), 10);
        var next_page = page_now - 1;
        $('#page_filter').val(next_page);
        TabelBodySite();
    });

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#keyword_by').change(function(){
        var keyword_by = $('#keyword_by').val();
        $.ajax({
            type  : 'POST',
            url   : '_Page/BodySite/FormFilter.php',
            data  : {keyword_by: keyword_by},
            success: function(data){
                $('#FormFilter').html(data);
            }
        });
    });

    $('#ProsesFilter').submit(function(e){
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelBodySite();
    });

    // ==============================
    // TAMBAH REFERENSI BODY SITE
    // ==============================

    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#nama_body_site').focus();
    });

    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();
        let button     = $('#ButtonTambah');
        let modal      = $('#ModalTambah');
        let notifikasi = $('#NotifikasiTambah');
        let buttonText = button.html();
        let formData   = new FormData(this);
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : '_Page/BodySite/ProsesTambah.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    notifikasi.html('');
                    $('#ProsesTambah')[0].reset();
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi body site berhasil ditambahkan.');
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val(1);
                    TabelBodySite();
                } else {
                    notifikasi.html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger"><small>Terjadi kesalahan pada server.</small></div>');
            }
        });
    });

    // DETAIL
    $(document).on('click', '.modal_detail', function () {
        var id_body_site = $(this).data('id');
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/BodySite/FormDetail.php',
            data  : {id_body_site: id_body_site},
            success: function(data){ $('#FormDetail').html(data); },
            error: function() { $('#FormDetail').html('<div class="alert alert-danger">Gagal memuat detail data.</div>'); }
        });
    });

    // EDIT BODY SITE
    $(document).on('click', '.modal_edit', function () {
        var id_body_site = $(this).data('id');
        $('#ModalEdit').modal('show');
        $('#NotifikasiEdit').html('');
        $('#FormEdit').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/BodySite/FormEdit.php',
            data  : {id_body_site: id_body_site},
            success: function(data){ $('#FormEdit').html(data); },
            error: function() { $('#FormEdit').html('<div class="alert alert-danger">Gagal memuat form edit.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();
        let button     = $('#ButtonEdit');
        let modal      = $('#ModalEdit');
        let notifikasi = $('#NotifikasiEdit');
        let buttonText = button.html();
        let formData   = new FormData(this);
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : '_Page/BodySite/ProsesEdit.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    notifikasi.html('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi body site berhasil diperbarui.');
                    TabelBodySite();
                } else {
                    notifikasi.html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger"><small>Terjadi kesalahan pada server.</small></div>');
            }
        });
    });

    // HAPUS BODY SITE
    $(document).on('click', '.modal_hapus', function () {
        var id_body_site = $(this).data('id');
        $('#ModalHapus').modal('show');
        $('#NotifikasiHapus').html('');
        $('#FormHapus').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/BodySite/FormHapus.php',
            data  : {id_body_site: id_body_site},
            success: function(data){ $('#FormHapus').html(data); },
            error: function() { $('#FormHapus').html('<div class="alert alert-danger">Gagal memuat form hapus.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();
        let button     = $('#ButtonHapus');
        let modal      = $('#ModalHapus');
        let notifikasi = $('#NotifikasiHapus');
        let buttonText = button.html();
        let formData   = new FormData(this);
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : '_Page/BodySite/ProsesHapus.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    notifikasi.html('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi body site berhasil dihapus.');
                    TabelBodySite();
                } else {
                    notifikasi.html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger"><small>Terjadi kesalahan pada server.</small></div>');
            }
        });
    });
    // ==============================
    // EKSPOR DATA BODY SITE
    // ==============================

    // Hitung total baris saat modal ekspor dibuka
    $('#ModalDownload').on('show.bs.modal', function () {
        var ProsesFilter = $('#ProsesFilter').serialize();
        $.ajax({
            type: 'POST',
            url: '_Page/BodySite/TabelBodySite.php',
            data: ProsesFilter,
            success: function (data) {
                let wrapper = $('<div>').html(data);
                let firstRow = wrapper.find('tr').first();
                let totalRows = firstRow.attr('data-page-count') ? parseInt(firstRow.attr('data-page-count'), 10) * 10 : 0;
                if (isNaN(totalRows)) { totalRows = 0; }
                $('#export_total_rows').val(totalRows);
            }
        });
    });

    // ==============================
    // IMPOR DATA BODY SITE
    // ==============================

    // Fokus dan reset notifikasi saat modal impor dibuka
    $('#ModalUpload').on('shown.bs.modal', function () {
        $('#NotifikasiUpload').html('');
        $('#dropzoneTextBodySite').text('Seret file Excel ke sini atau klik untuk memilih');
        $('#file_body_site').val('');
    });

    // Dropzone klik untuk pilih file
    $('#dropzoneBodySite').on('click', function () {
        $('#file_body_site').click();
    });

    // Dropzone drag over
    $('#dropzoneBodySite').on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('drag-over');
    });

    // Dropzone drag leave
    $('#dropzoneBodySite').on('dragleave', function () {
        $(this).removeClass('drag-over');
    });

    // Dropzone drop
    $('#dropzoneBodySite').on('drop', function (e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
        var files = e.originalEvent.dataTransfer.files;
        if (files.length) {
            var dt = new DataTransfer();
            dt.items.add(files[0]);
            $('#file_body_site').prop('files', dt.files);
            $('#dropzoneTextBodySite').text(files[0].name);
        }
    });

    // File input change
    $('#file_body_site').on('change', function () {
        if (this.files.length) {
            $('#dropzoneTextBodySite').text(this.files[0].name);
        } else {
            $('#dropzoneTextBodySite').text('Seret file Excel ke sini atau klik untuk memilih');
        }
    });

    // Submit impor
    $(document).on('submit', '#ProsesUpload', function (e) {
        e.preventDefault();

        let button = $('#ButtonUpload');
        let notifikasi = $('#NotifikasiUpload');
        let buttonText = button.html();
        let formData = new FormData(this);

        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url: '_Page/BodySite/ProsesUpload.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);

                if (response.status === 'success') {
                    let summary = response.summary || { success: 0, failed: 0 };
                    let alertClass = summary.failed > 0 ? 'alert-warning' : 'alert-success';

                    notifikasi.append('<div class="alert ' + alertClass + ' mb-2">' + response.message + '</div>');

                    // Tampilkan tabel hasil per baris
                    if (response.results && response.results.length > 0) {
                        let resultTable = $('<div class="table-responsive mt-2"><table class="table table-sm mb-0"><thead><tr><th style="width:50px">Baris</th><th style="width:80px">Status</th><th>Keterangan</th></tr></thead><tbody></tbody></table></div>');
                        (response.results).forEach(function (result) {
                            let isSuccess = result.status === 'success';
                            let row = $('<tr>');
                            row.append('<td>' + result.row + '</td>');
                            row.append('<td class="' + (isSuccess ? 'text-success' : 'text-danger') + '">' + (isSuccess ? 'Berhasil' : 'Gagal') + '</td>');
                            row.append('<td>' + (result.message || '-') + '</td>');
                            resultTable.find('tbody').append(row);
                        });
                        notifikasi.append(resultTable);
                    }

                    // Reset form dan dropzone
                    $('#ProsesUpload')[0].reset();
                    $('#dropzoneTextBodySite').text('Seret file Excel ke sini atau klik untuk memilih');

                    // Refresh tabel
                    TabelBodySite();
                } else {
                    notifikasi.html('<div class="alert alert-danger mb-0">' + (response.message || 'Import gagal.') + '</div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger mb-0">Terjadi kesalahan pada server.</div>');
            }
        });
    });
});
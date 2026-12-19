$(document).ready(function() {
    // ====================================================================
    // KONSTANTA
    // ====================================================================
    var MAX_UPLOAD_BYTES = 2 * 1024 * 1024; // 2 MB
    var DROPZONE_DEFAULT_TEXT = 'Seret file Excel ke sini atau klik untuk memilih';

    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    function tampilkanToastSukses(pesan) {
        var toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(pesan || 'Data unit/satuan berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Mengambil baris tabel sesuai filter aktif lalu menampilkannya beserta paging
    function TabelUnit() {
        var ProsesFilter = $('#ProsesFilter').serialize();
        var target = $('#tabel_unit');
        target.addClass('blur-loading');
        $.ajax({
            type   : 'POST',
            url    : '_Page/Unit/TabelUnit.php',
            data   : ProsesFilter,
            success: function(data) {
                var wrapper     = $('<div>').html(data);
                var rowHtml     = wrapper.find('tr');
                var firstRow    = rowHtml.first();
                var pageCount   = parseInt(firstRow.attr('data-page-count'), 10);
                var currentPage = parseInt(firstRow.attr('data-current-page'), 10);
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
            },
            error: function() {
                target.removeClass('blur-loading');
            }
        });
    }

    // Menampilkan notifikasi error/sukses pada modal dengan kelas alert Bootstrap
    function tampilkanNotifikasi(target, kelas, pesan) {
        target.html('<div class="alert ' + kelas + ' mb-0"><small>' + pesan + '</small></div>');
    }

    // Mengirim form FormData ke endpoint PHP dengan pola tombol loading yang sama
    function kirimFormData(form, url, button, notifikasi, onSuccess) {
        var buttonText = button.html();
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : url,
            type       : 'POST',
            data       : new FormData(form),
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    onSuccess(response);
                } else {
                    tampilkanNotifikasi(notifikasi, 'alert-danger', response.message || 'Terjadi kesalahan.');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                tampilkanNotifikasi(notifikasi, 'alert-danger', 'Terjadi kesalahan pada server.');
            }
        });
    }

    // Mengatur teks dropzone sesuai file yang dipilih
    function setTeksDropzone(teks) {
        $('#dropzoneTextUnit').text(teks);
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // Menu aksi tabel dipindah ke body agar tidak terpotong oleh table-responsive
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('unitDropdownPlaceholder')) return;
        var placeholder = document.createComment('unit-dropdown-menu');
        menu.before(placeholder);
        menu.data('unitDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('unitDropdownPlaceholder');
        }).first();
        var placeholder = menu.data('unitDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('unitDropdownPlaceholder');
    });

    TabelUnit();

    // ---------- Paging ----------
    $(document).on('click', '#next_page', function() {
        $('#page_filter').val(parseInt($('#page_filter').val(), 10) + 1);
        TabelUnit();
    });
    $(document).on('click', '#previous_page', function() {
        $('#page_filter').val(parseInt($('#page_filter').val(), 10) - 1);
        TabelUnit();
    });

    // ---------- Filter ----------
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#ProsesFilter').submit(function(e){
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelUnit();
    });

    // ---------- Tambah ----------
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#nama_unit').focus();
    });

    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Unit/ProsesTambah.php', $('#ButtonTambah'), $('#NotifikasiTambah'), function (response) {
            $('#NotifikasiTambah').html('');
            $('#ProsesTambah')[0].reset();
            $('#ModalTambah').modal('hide');
            tampilkanToastSukses(response.message);
            $('#ProsesFilter')[0].reset();
            $('#page_filter').val(1);
            TabelUnit();
        });
    });

    // ---------- Detail ----------
    $(document).on('click', '.modal_detail', function (e) {
        e.preventDefault();
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Unit/FormDetail.php',
            data  : {id_unit: $(this).data('id')},
            success: function(data){ $('#FormDetail').html(data); },
            error  : function() { $('#FormDetail').html('<div class="alert alert-danger">Gagal memuat detail data.</div>'); }
        });
    });

    // ---------- Edit ----------
    $(document).on('click', '.modal_edit', function (e) {
        e.preventDefault();
        $('#ModalEdit').modal('show');
        $('#NotifikasiEdit').html('');
        $('#FormEdit').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Unit/FormEdit.php',
            data  : {id_unit: $(this).data('id')},
            success: function(data){ $('#FormEdit').html(data); },
            error  : function() { $('#FormEdit').html('<div class="alert alert-danger">Gagal memuat form edit.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Unit/ProsesEdit.php', $('#ButtonEdit'), $('#NotifikasiEdit'), function (response) {
            $('#NotifikasiEdit').html('');
            $('#ModalEdit').modal('hide');
            tampilkanToastSukses(response.message);
            TabelUnit();
        });
    });

    // ---------- Hapus ----------
    $(document).on('click', '.modal_hapus', function (e) {
        e.preventDefault();
        $('#ModalHapus').modal('show');
        $('#NotifikasiHapus').html('');
        $('#FormHapus').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Unit/FormHapus.php',
            data  : {id_unit: $(this).data('id')},
            success: function(data){ $('#FormHapus').html(data); },
            error  : function() { $('#FormHapus').html('<div class="alert alert-danger">Gagal memuat form hapus.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Unit/ProsesHapus.php', $('#ButtonHapus'), $('#NotifikasiHapus'), function (response) {
            $('#NotifikasiHapus').html('');
            $('#ModalHapus').modal('hide');
            tampilkanToastSukses(response.message);
            TabelUnit();
        });
    });

    // ---------- Ekspor ----------
    // Total baris diambil dari hasil filter aktif (data-total-rows), bukan perkiraan
    $('#ModalDownload').on('show.bs.modal', function () {
        $('#export_total_rows').val('0');
        $.ajax({
            type   : 'POST',
            url    : '_Page/Unit/TabelUnit.php',
            data   : $('#ProsesFilter').serialize(),
            success: function (data) {
                var firstRow = $('<div>').html(data).find('tr').first();
                var totalRows = parseInt(firstRow.attr('data-total-rows'), 10);
                $('#export_total_rows').val(isNaN(totalRows) ? 0 : totalRows);
            }
        });
    });

    // Ekspor memakai parameter filter yang sama dengan tabel
    $('#ProsesExport').on('submit', function (e) {
        e.preventDefault();
        window.open('_Page/Unit/ProsesExport.php?' + $('#ProsesFilter').serialize(), '_blank');
    });

    // ---------- Impor ----------
    $('#ModalUpload').on('shown.bs.modal', function () {
        $('#NotifikasiUpload').html('');
        setTeksDropzone(DROPZONE_DEFAULT_TEXT);
        $('#file_unit').val('');
    });

    // Klik dropzone membuka pemilih file
    $('#dropzoneUnit').on('click', function () {
        $('#file_unit').click();
    });

    $('#dropzoneUnit').on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('drag-over');
    });

    $('#dropzoneUnit').on('dragleave', function () {
        $(this).removeClass('drag-over');
    });

    // Validasi tipe dan ukuran file saat file dijatuhkan ke dropzone
    function pilihFileImpor(file) {
        var extension = file.name.split('.').pop().toLowerCase();
        if (['xlsx', 'xls'].indexOf(extension) === -1) {
            tampilkanNotifikasi($('#NotifikasiUpload'), 'alert-danger mb-0', 'Format file harus .xlsx atau .xls.');
            return false;
        }
        if (file.size > MAX_UPLOAD_BYTES) {
            tampilkanNotifikasi($('#NotifikasiUpload'), 'alert-danger mb-0', 'Ukuran file melebihi 2 MB. Bagi data menjadi beberapa file.');
            return false;
        }
        $('#NotifikasiUpload').html('');
        setTeksDropzone(file.name);
        return true;
    }

    $('#dropzoneUnit').on('drop', function (e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
        var files = e.originalEvent.dataTransfer.files;
        if (!files.length) return;
        if (!pilihFileImpor(files[0])) {
            $('#file_unit').val('');
            return;
        }
        var dt = new DataTransfer();
        dt.items.add(files[0]);
        $('#file_unit').prop('files', dt.files);
    });

    $('#file_unit').on('change', function () {
        if (!this.files.length) {
            setTeksDropzone(DROPZONE_DEFAULT_TEXT);
            return;
        }
        if (!pilihFileImpor(this.files[0])) {
            this.value = '';
        }
    });

    $(document).on('submit', '#ProsesUpload', function (e) {
        e.preventDefault();
        var button = $('#ButtonUpload');
        var notifikasi = $('#NotifikasiUpload');
        var buttonText = button.html();
        var formData = new FormData(this);

        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url        : '_Page/Unit/ProsesUpload.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);

                if (response.status !== 'success') {
                    tampilkanNotifikasi(notifikasi, 'alert-danger', response.message || 'Import gagal.');
                    return;
                }

                var summary = response.summary || { success: 0, failed: 0 };
                var alertClass = summary.failed > 0 ? 'alert-warning' : 'alert-success';
                notifikasi.append('<div class="alert ' + alertClass + ' mb-2">' + response.message + '</div>');

                // Tabel hasil per baris (notifikasi bisa di-scroll)
                if (response.results && response.results.length > 0) {
                    var resultTable = $('<div class="table-responsive mt-2"><table class="table table-sm mb-0"><thead><tr><th style="width:60px">Baris</th><th style="width:90px">Status</th><th>Keterangan</th></tr></thead><tbody></tbody></table></div>');
                    response.results.forEach(function (result) {
                        var isSuccess = result.status === 'success';
                        var row = $('<tr>');
                        row.append($('<td>').text(result.row));
                        row.append($('<td>').addClass(isSuccess ? 'text-success' : 'text-danger').text(isSuccess ? 'Berhasil' : 'Gagal'));
                        row.append($('<td>').text(result.message || '-'));
                        resultTable.find('tbody').append(row);
                    });
                    notifikasi.append(resultTable);
                }

                $('#ProsesUpload')[0].reset();
                setTeksDropzone(DROPZONE_DEFAULT_TEXT);
                TabelUnit();
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                tampilkanNotifikasi(notifikasi, 'alert-danger', 'Terjadi kesalahan pada server.');
            }
        });
    });
});

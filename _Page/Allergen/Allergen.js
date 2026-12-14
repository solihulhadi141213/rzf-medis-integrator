$(document).ready(function() {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    // Tampilkan notifikasi sukses menggunakan Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        var toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;

        $('#toastMessage').text(pesan || 'Data allergen berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }
    
    // Tabel Referensi Alergen
    function TabelAlergen() {
        var ProsesFilter = $('#ProsesFilter').serialize();
        let target = $('#tabel_alergen');

        target.addClass('blur-loading');

        $.ajax({
            type   : 'POST',
            url    : '_Page/Allergen/TabelReferensiAlergen.php',
            data   : ProsesFilter,
            success: function(data) {
                let wrapper     = $('<div>').html(data);
                let rowHtml     = wrapper.find('tr');
                let firstRow    = rowHtml.first();
                let pageCount   = parseInt(firstRow.attr('data-page-count'), 10);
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

                    $('#page_info').html(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) {
                        $('#page_filter').val(currentPage);
                    }
                    $('#previous_page').prop('disabled', currentPage <= 1);
                    $('#next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);

                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 150);
            }
        });
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================
    
    // Pindahkan menu opsi ke body agar tidak terpotong overflow tabel atau card.
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('allergenDropdownPlaceholder')) return;

        var placeholder = document.createComment('allergen-dropdown-menu');
        menu.before(placeholder);
        menu.data('allergenDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    // Kembalikan menu ke baris tabel setelah dropdown ditutup.
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('allergenDropdownPlaceholder');
        }).first();
        var placeholder = menu.data('allergenDropdownPlaceholder');

        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('allergenDropdownPlaceholder');
    });

    // Load Tabel Pada Saat Pertama Kali
    TabelAlergen();

     //Pagging
    $(document).on('click', '#next_page', function() {
        var page_now = parseInt($('#page_filter').val(), 10); // Pastikan nilai diambil sebagai angka
        var next_page = page_now + 1;
        $('#page_filter').val(next_page);
        TabelAlergen(0);
    });
    $(document).on('click', '#previous_page', function() {
        var page_now = parseInt($('#page_filter').val(), 10); // Pastikan nilai diambil sebagai angka
        var next_page = page_now - 1;
        $('#page_filter').val(next_page);
        TabelAlergen(0);
    });

    // Auto Focus Keyword
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    // Keyword By
    $('#keyword_by').change(function(){
        var keyword_by = $('#keyword_by').val();
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Allergen/FormFilter.php',
            data        : {keyword_by: keyword_by},
            success     : function(data){
                $('#FormFilter').html(data);
            }
        });
    });

    // Submit Pencarian Kunjungan
    $('#ProsesFilter').submit(function(e){
        e.preventDefault();

        // Reset Page
        $('#page_filter').val('1');

        // Hidden Modal
        $('#ModalFilter').modal('hide');

        // Reload Function
        TabelAlergen();
    });

    // ==============================
    // TAMBAH REFERENSI ALERGEN
    // ==============================

    // Fokus otomatis
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#kategori_alergen').focus();
    });
    

    // Handdle Submit Referensi Tindakan
    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();

        let form       = $(this);
        let button     = $('#ButtonTambah');
        let modal      = $('#ModalTambah');
        let notifikasi = $('#NotifikasiTambah');

        // Simpan isi tombol awal
        let buttonText = button.html();

        // Ambil data form
        let formData = new FormData(this);

        // Kosongkan notifikasi
        notifikasi.html('');

        // Loading tombol
        button.prop('disabled', true).html(`<span class="spinner-border spinner-border-sm me-1"></span> Loading...`);

        $.ajax({
            url        : '_Page/Allergen/ProsesTambah.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,

            success: function (response) {

                // Kembalikan tombol seperti semula
                button.prop('disabled', false).html(buttonText);

                if (response.status === 'success') {

                    // Kosongkan notifikasi
                    notifikasi.html('');

                    // Reset form
                    $('#ProsesTambah')[0].reset();

                    // Tutup modal
                    modal.modal('hide');

                    // Tampilkan toast sukses dari index.php.
                    tampilkanToastSukses(response.message || 'Referensi alergen berhasil ditambahkan.');

                    // Reset Filter Kembali Ke halaman 1 (Belulum)
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val(1);

                    // Tampilkan Ulang (Refresh Tabel)
                    TabelAlergen();

                } else {

                    // Tampilkan error
                    notifikasi.html(`
                        <div class="alert alert-danger">
                            <small>${response.message}</small>
                        </div>
                    `);
                }
            },

            error: function () {

                // Kembalikan tombol
                button.prop('disabled', false).html(buttonText);

                // Error server
                notifikasi.html(`
                    <div class="alert alert-danger">
                        <small>Terjadi kesalahan pada server.</small>
                    </div>
                `);
            }
        });
    });

    // DETAIL
    $(document).on('click', '.modal_detail', function () {

        // Tangkap ID dan Kategori
        var id_alergi_alergen = $(this).data('id');
        var kategori              = $(this).data('kategori');

        // Munculkan Modal
        $('#ModalDetail').modal('show');

        // Loading Form
        $('#FormDetail').html('Loading...');

        // Tampilkan Dengan AJAX
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Allergen/FormDetail.php',
            data        : {id_alergi_alergen: id_alergi_alergen},
            success     : function(data){
                $('#FormDetail').html(data);
            }
        });
    });

    // EDIT ALERGEN
    $(document).on('click', '.modal_edit', function () {

        // Tangkap ID dan Kategori
        var id_alergi_alergen = $(this).data('id');

        // Munculkan Modal
        $('#ModalEdit').modal('show');

        // Kosongkan Notifikasi
        $('#NotifikasiEdit').html('');

        // Loading Form
        $('#FormEdit').html('Loading...');

        // Tampilkan Dengan AJAX
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Allergen/FormEdit.php',
            data        : {id_alergi_alergen: id_alergi_alergen},
            success     : function(data){
                $('#FormEdit').html(data);
            }
        });
    });

    // Handdle Submit Edit Referensi Tindakan
    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();

        let form       = $(this);
        let button     = $('#ButtonEdit');
        let modal      = $('#ModalEdit');
        let notifikasi = $('#NotifikasiEdit');

        // Simpan isi tombol awal
        let buttonText = button.html();

        // Ambil data form
        let formData = new FormData(this);

        // Kosongkan notifikasi
        notifikasi.html('');

        // Loading tombol
        button.prop('disabled', true).html(`<span class="spinner-border spinner-border-sm me-1"></span> Loading...`);

        $.ajax({
            url        : '_Page/Allergen/ProsesEdit.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,

            success: function (response) {

                // Kembalikan tombol seperti semula
                button.prop('disabled', false).html(buttonText);

                if (response.status === 'success') {

                    // Kosongkan notifikasi
                    notifikasi.html('');

                    // Tutup modal
                    modal.modal('hide');

                    // Tampilkan toast sukses dari index.php.
                    tampilkanToastSukses(response.message || 'Referensi alergen berhasil diperbarui.');
                    
                    // Tampilkan Ulang (Refresh Tabel)
                    TabelAlergen();

                } else {

                    // Tampilkan error
                    notifikasi.html(`
                        <div class="alert alert-danger">
                            <small>${response.message}</small>
                        </div>
                    `);
                }
            },

            error: function () {

                // Kembalikan tombol
                button.prop('disabled', false).html(buttonText);

                // Error server
                notifikasi.html(`
                    <div class="alert alert-danger">
                        <small>Terjadi kesalahan pada server.</small>
                    </div>
                `);
            }
        });
    });

    // HAPUS ALERGEN
    $(document).on('click', '.modal_hapus', function () {

        // Tangkap ID dan Kategori
        var id_alergi_alergen = $(this).data('id');

        // Munculkan Modal
        $('#ModalHapus').modal('show');

        // Kosongkan Notifikasi
        $('#NotifikasiHapus').html('');

        // Loading Form
        $('#FormHapus').html('Loading...');

        // Tampilkan Dengan AJAX
        $.ajax({
            type 	    : 'POST',
            url 	    : '_Page/Allergen/FormHapus.php',
            data        : {id_alergi_alergen: id_alergi_alergen},
            success     : function(data){
                $('#FormHapus').html(data);
            }
        });
    });

    // Handdle Submit Hapus Referensi Tindakan
    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();

        let form       = $(this);
        let button     = $('#ButtonHapus');
        let modal      = $('#ModalHapus');
        let notifikasi = $('#NotifikasiHapus');

        // Simpan isi tombol awal
        let buttonText = button.html();

        // Ambil data form
        let formData = new FormData(this);

        // Kosongkan notifikasi
        notifikasi.html('');

        // Loading tombol
        button.prop('disabled', true).html(`<span class="spinner-border spinner-border-sm me-1"></span> Loading...`);

        $.ajax({
            url        : '_Page/Allergen/ProsesHapus.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,

            success: function (response) {

                // Kembalikan tombol seperti semula
                button.prop('disabled', false).html(buttonText);

                if (response.status === 'success') {

                    // Kosongkan notifikasi
                    notifikasi.html('');

                    // Tutup modal
                    modal.modal('hide');

                    // Tampilkan toast sukses dari index.php.
                    tampilkanToastSukses(response.message || 'Referensi alergen berhasil dihapus.');
                    
                    // Tampilkan Ulang (Refresh Tabel)
                    TabelAlergen();

                } else {

                    // Tampilkan error
                    notifikasi.html(`
                        <div class="alert alert-danger">
                            <small>${response.message}</small>
                        </div>
                    `);
                }
            },

            error: function () {

                // Kembalikan tombol
                button.prop('disabled', false).html(buttonText);

                // Error server
                notifikasi.html(`
                    <div class="alert alert-danger">
                        <small>Terjadi kesalahan pada server.</small>
                    </div>
                `);
            }
        });
    });


    // UPLOAD / IMPORT REFERENSI ALERGEN
    $(document).on('submit', '#ProsesUpload', function (e) {
        e.preventDefault();

        let button     = $('#ButtonUpload');
        let modal      = $('#ModalUpload');
        let notifikasi = $('#NotifikasiUpload');
        let buttonText = button.html();
        let formData   = new FormData(this);

        // Reset notifikasi
        notifikasi.html('');

        // Loading
        button.prop('disabled', true).html(`
            <span class="spinner-border spinner-border-sm me-1"></span> Loading...
        `);

        $.ajax({
            url         : '_Page/Allergen/ProsesUpload.php',
            type        : 'POST',
            data        : formData,
            dataType    : 'json',
            processData : false,
            contentType : false,

            success: function (response) {

                // Restore button
                button.prop('disabled', false).html(buttonText);

                if (response.status === 'success') {
                    let summary = response.summary || { success: 0, failed: 0 };
                    let alertClass = summary.failed > 0 ? 'alert-warning' : 'alert-success';
                    let resultTable = $('<div class="table-responsive mt-2"><table class="table table-sm mb-0"><thead><tr><th>Baris Excel</th><th>Status</th><th>Keterangan</th></tr></thead><tbody></tbody></table></div>');

                    (response.results || []).forEach(function (result) {
                        let isSuccess = result.status === 'success';
                        let row = $('<tr>');
                        row.append($('<td>').text(result.row));
                        row.append($('<td>').addClass(isSuccess ? 'text-success' : 'text-danger').text(isSuccess ? 'Berhasil' : 'Gagal'));
                        row.append($('<td>').text(result.message || '-'));
                        resultTable.find('tbody').append(row);
                    });

                    notifikasi.append($('<div>').addClass('alert ' + alertClass + ' mb-2').text(response.message || 'Import selesai.'));
                    if (response.results && response.results.length > 0) {
                        notifikasi.append(resultTable);
                    }

                    // Reset form
                    $('#ProsesUpload')[0].reset();
                    $('#dropzoneTextAlergen').text('Seret file Excel ke sini atau klik untuk memilih');

                    // Refresh tabel
                    TabelAlergen();

                } else {

                    notifikasi.empty().append(
                        $('<div>').addClass('alert alert-danger').text(response.message || 'Import gagal.')
                    );
                }
            },

            error: function () {

                button.prop('disabled', false).html(buttonText);

                notifikasi.empty().append(
                    $('<div>').addClass('alert alert-danger').text('Terjadi kesalahan pada server.')
                );
            }
        });
    });
    
    // ==============================
    // DROPZONE UPLOAD ALERGEN
    // ==============================
    (function() {
        var dropzone = document.getElementById('dropzoneAlergen');
        var fileInput = document.getElementById('file_alergen');
        var dropzoneText = document.getElementById('dropzoneTextAlergen');

        if (!dropzone || !fileInput || !dropzoneText) return;

        dropzone.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropzone.classList.add('drag-over');
        });

        dropzone.addEventListener('dragleave', function() {
            dropzone.classList.remove('drag-over');
        });

        dropzone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropzone.classList.remove('drag-over');
            var files = e.dataTransfer.files;
            if (files.length) {
                var dt = new DataTransfer();
                dt.items.add(files[0]);
                fileInput.files = dt.files;
                dropzoneText.textContent = files[0].name;
            }
        });

        fileInput.addEventListener('change', function() {
            if (fileInput.files.length) {
                dropzoneText.textContent = fileInput.files[0].name;
            } else {
                dropzoneText.textContent = 'Seret file Excel ke sini atau klik untuk memilih';
            }
        });
    })();

});

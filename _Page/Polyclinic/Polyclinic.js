$(document).ready(function() {
    // ====================================================================
    // KONSTANTA
    // ====================================================================
    var KODE_PANJANG    = 8;
    var KODE_KARAKTER   = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    function tampilkanToastSukses(pesan) {
        var toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(pesan || 'Data poliklinik berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Mengambil baris tabel sesuai filter aktif lalu menampilkannya beserta paging
    function TabelPolyclinic() {
        var ProsesFilter = $('#ProsesFilter').serialize();
        var target = $('#tabel_polyclinic');
        target.addClass('blur-loading');
        $.ajax({
            type   : 'POST',
            url    : '_Page/Polyclinic/TabelPolyclinic.php',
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

    // Menampilkan notifikasi pada modal dengan kelas alert Bootstrap
    function tampilkanNotifikasi(target, kelas, pesan) {
        target.html('<div class="alert ' + kelas + ' mb-0"><small>' + $('<div>').text(pesan).html() + '</small></div>');
    }

    // Mengirim FormData ke endpoint PHP dengan pola tombol loading yang sama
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

    // Membuat kode acak (huruf besar dan angka) menggunakan generator kriptografi browser
    function buatKodeAcak() {
        var nilai = new Uint32Array(KODE_PANJANG);
        window.crypto.getRandomValues(nilai);
        var hasil = '';
        for (var i = 0; i < KODE_PANJANG; i++) {
            hasil += KODE_KARAKTER.charAt(nilai[i] % KODE_KARAKTER.length);
        }
        return hasil;
    }

    // Mengosongkan dan mengunci ID Location saat generate SATUSEHAT dicentang
    function aturIdLocationTambah(generate) {
        $('#id_location_tambah').prop('readonly', generate);
        if (generate) {
            $('#id_location_tambah').val('');
        }
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // Menu aksi tabel dipindah ke body agar tidak terpotong oleh table-responsive
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('polyclinicDropdownPlaceholder')) return;
        var placeholder = document.createComment('polyclinic-dropdown-menu');
        menu.before(placeholder);
        menu.data('polyclinicDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('polyclinicDropdownPlaceholder');
        }).first();
        var placeholder = menu.data('polyclinicDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('polyclinicDropdownPlaceholder');
    });

    TabelPolyclinic();

    // ---------- Paging ----------
    $(document).on('click', '#next_page', function() {
        $('#page_filter').val(parseInt($('#page_filter').val(), 10) + 1);
        TabelPolyclinic();
    });
    $(document).on('click', '#previous_page', function() {
        $('#page_filter').val(parseInt($('#page_filter').val(), 10) - 1);
        TabelPolyclinic();
    });

    // ---------- Filter ----------
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#ProsesFilter').submit(function(e){
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelPolyclinic();
    });

    // ---------- Tambah ----------
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#kode_poli_tambah').focus();
    });

    // Generate kode otomatis pada form tambah dan edit
    $(document).on('click', '#btnGenerateKodeTambah, #btnGenerateKodeEdit', function () {
        var target = this.id === 'btnGenerateKodeTambah' ? '#kode_poli_tambah' : '#kode_poli_edit';
        $(target).val(buatKodeAcak());
    });

    // Checkbox generate SATUSEHAT: kosongkan dan kunci ID Location
    $('#chk_generate_tambah').on('change', function () {
        aturIdLocationTambah(this.checked);
    });

    $('#ModalTambah').on('hidden.bs.modal', function () {
        $('#ProsesTambah')[0].reset();
        aturIdLocationTambah(false);
        $('#NotifikasiTambah').html('');
    });

    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Polyclinic/ProsesTambah.php', $('#ButtonTambah'), $('#NotifikasiTambah'), function (response) {
            $('#NotifikasiTambah').html('');
            $('#ModalTambah').modal('hide');
            tampilkanToastSukses(response.message);
            $('#ProsesFilter')[0].reset();
            $('#page_filter').val(1);
            TabelPolyclinic();
        });
    });

    // ---------- Detail ----------
    $(document).on('click', '.modal_detail', function (e) {
        e.preventDefault();
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Polyclinic/FormDetail.php',
            data  : {id_polyclinic: $(this).data('id')},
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
            url   : '_Page/Polyclinic/FormEdit.php',
            data  : {id_polyclinic: $(this).data('id')},
            success: function(data){ $('#FormEdit').html(data); },
            error  : function() { $('#FormEdit').html('<div class="alert alert-danger">Gagal memuat form edit.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Polyclinic/ProsesEdit.php', $('#ButtonEdit'), $('#NotifikasiEdit'), function (response) {
            $('#NotifikasiEdit').html('');
            $('#ModalEdit').modal('hide');
            tampilkanToastSukses(response.message);
            TabelPolyclinic();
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
            url   : '_Page/Polyclinic/FormHapus.php',
            data  : {id_polyclinic: $(this).data('id')},
            success: function(data){ $('#FormHapus').html(data); },
            error  : function() { $('#FormHapus').html('<div class="alert alert-danger">Gagal memuat form hapus.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Polyclinic/ProsesHapus.php', $('#ButtonHapus'), $('#NotifikasiHapus'), function (response) {
            $('#NotifikasiHapus').html('');
            $('#ModalHapus').modal('hide');
            tampilkanToastSukses(response.message);
            TabelPolyclinic();
        });
    });

    // ---------- Ekspor ----------
    // Total baris diambil dari hasil filter aktif (data-total-rows)
    $('#ModalDownload').on('show.bs.modal', function () {
        $('#export_total_rows').val('0');
        $.ajax({
            type   : 'POST',
            url    : '_Page/Polyclinic/TabelPolyclinic.php',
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
        window.open('_Page/Polyclinic/ProsesExport.php?' + $('#ProsesFilter').serialize(), '_blank');
    });
});

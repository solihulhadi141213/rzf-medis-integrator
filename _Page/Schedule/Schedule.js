$(document).ready(function() {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    function tampilkanToastSukses(pesan) {
        var toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(pesan || 'Jadwal dokter berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // Mengambil baris tabel sesuai filter aktif lalu menampilkannya beserta paging
    function TabelSchedule() {
        var target = $('#tabel_schedule');
        target.addClass('blur-loading');
        $.ajax({
            type   : 'POST',
            url    : '_Page/Schedule/TabelSchedule.php',
            data   : $('#ProsesFilter').serialize(),
            success: function(data) {
                var rowHtml     = $('<div>').html(data).find('tr');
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

    // Validasi jam di browser: jam mulai harus lebih kecil dari jam selesai
    function jamValid($form, notifikasi) {
        var mulai   = $form.find('[name="jam_mulai"]').val();
        var selesai = $form.find('[name="jam_selesai"]').val();
        if (mulai && selesai && mulai >= selesai) {
            tampilkanNotifikasi(notifikasi, 'alert-warning', 'Jam mulai harus lebih kecil dari jam selesai.');
            return false;
        }
        return true;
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

    // Konfigurasi AJAX Select2 (pencarian + paging) sesuai format endpoint referensi
    function select2Ajax(url) {
        return {
            url: url,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { keyword: params.term || '', page: params.page || 1 };
            },
            processResults: function (data) {
                return { results: data.results || [], pagination: { more: !!(data.pagination && data.pagination.more) } };
            },
            cache: true
        };
    }

    // Inisialisasi Select2 Poliklinik dan Dokter di dalam modal tertentu
    function initSelect2($container, $modal) {
        $container.find('.select2-poliklinik').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Pilih poliklinik...',
            ajax: select2Ajax('_Page/Schedule/Select2Polyclinic.php')
        });
        $container.find('.select2-dokter').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Pilih dokter...',
            ajax: select2Ajax('_Page/Schedule/Select2Doctor.php')
        });
    }

    // Mengisi Select2 dengan opsi terpilih (dipakai saat tambah dari koordinat tabel)
    function setSelect2Value($select, id, text) {
        $select.empty();
        if (id) {
            $select.append(new Option(text, id, true, true));
        }
        $select.trigger('change');
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // Menu aksi tabel dipindah ke body agar tidak terpotong oleh table-responsive
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('scheduleDropdownPlaceholder')) return;
        var placeholder = document.createComment('schedule-dropdown-menu');
        menu.before(placeholder);
        menu.data('scheduleDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('scheduleDropdownPlaceholder');
        }).first();
        var placeholder = menu.data('scheduleDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('scheduleDropdownPlaceholder');
    });

    // Select2 form tambah cukup diinisialisasi sekali karena form-nya statis
    initSelect2($('#ProsesTambah'), $('#ModalTambah'));

    TabelSchedule();

    // ---------- Paging ----------
    $(document).on('click', '#next_page', function() {
        $('#page_filter').val(parseInt($('#page_filter').val(), 10) + 1);
        TabelSchedule();
    });
    $(document).on('click', '#previous_page', function() {
        $('#page_filter').val(parseInt($('#page_filter').val(), 10) - 1);
        TabelSchedule();
    });

    // ---------- Filter ----------
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#ProsesFilter').submit(function(e){
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelSchedule();
    });

    // ---------- Tambah ----------
    // Tombol "Tambah Jadwal" (kosong) atau tombol "+ Tambah" pada sel tabel (terisi sesuai koordinat)
    $(document).on('click', '.modal_tambah', function (e) {
        e.preventDefault();
        var $button = $(this);
        $('#ProsesTambah')[0].reset();
        $('#NotifikasiTambah').html('');
        setSelect2Value($('#poliklinik_tambah'), $button.data('polyclinic-id'), $button.data('polyclinic-name'));
        setSelect2Value($('#dokter_tambah'), $button.data('doctor-id'), $button.data('doctor-name'));
        $('#hari_tambah').val($button.data('day') || '');
        $('#ModalTambah').modal('show');
    });

    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();
        if (!jamValid($(this), $('#NotifikasiTambah'))) return;
        kirimFormData(this, '_Page/Schedule/ProsesTambah.php', $('#ButtonTambah'), $('#NotifikasiTambah'), function (response) {
            $('#ModalTambah').modal('hide');
            tampilkanToastSukses(response.message);
            TabelSchedule();
        });
    });

    // ---------- Detail ----------
    $(document).on('click', '.modal_detail', function (e) {
        e.preventDefault();
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Schedule/FormDetail.php',
            data  : {id_schedule: $(this).data('id')},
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
            url   : '_Page/Schedule/FormEdit.php',
            data  : {id_schedule: $(this).data('id')},
            success: function(data){
                $('#FormEdit').html(data);
                initSelect2($('#FormEdit'), $('#ModalEdit'));
            },
            error  : function() { $('#FormEdit').html('<div class="alert alert-danger">Gagal memuat form edit.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();
        if (!jamValid($(this), $('#NotifikasiEdit'))) return;
        kirimFormData(this, '_Page/Schedule/ProsesEdit.php', $('#ButtonEdit'), $('#NotifikasiEdit'), function (response) {
            $('#ModalEdit').modal('hide');
            tampilkanToastSukses(response.message);
            TabelSchedule();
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
            url   : '_Page/Schedule/FormHapus.php',
            data  : {id_schedule: $(this).data('id')},
            success: function(data){ $('#FormHapus').html(data); },
            error  : function() { $('#FormHapus').html('<div class="alert alert-danger">Gagal memuat form hapus.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();
        kirimFormData(this, '_Page/Schedule/ProsesHapus.php', $('#ButtonHapus'), $('#NotifikasiHapus'), function (response) {
            $('#ModalHapus').modal('hide');
            tampilkanToastSukses(response.message);
            TabelSchedule();
        });
    });
});

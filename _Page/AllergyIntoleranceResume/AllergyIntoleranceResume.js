$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/AllergyIntoleranceResume/';
    const PATIENT_URL = '_Page/Pasien/';
    const ENCOUNTER_URL = '_Page/Kunjungan/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi Bootstrap Toast dari index.php (kuning bila ada peringatan).
    function tampilkanToastSukses(pesan, warning) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).toggleClass('text-bg-success', !warning).toggleClass('text-bg-warning', !!warning);
        $('#toastMessage').text(pesan || 'Data alergi berhasil diperbarui.');
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: warning ? 6000 : 2500 }).show();
    }

    // Tampilkan pesan error aman tanpa menyisipkan HTML mentah dari server.
    function tampilkanAlertError(container, pesan) {
        container.empty().append(
            $('<div>').addClass('alert alert-danger mb-0').append(
                $('<small>').text(pesan || 'Terjadi kesalahan pada server.')
            )
        );
    }

    // Ambil pesan dari respons JSON error (HTTP 4xx/5xx) atau gunakan pesan cadangan.
    function pesanDariXhr(xhr, cadangan) {
        return (xhr && xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : cadangan;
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
                    options.notifikasi.empty();
                    options.onSuccess(response);
                } else {
                    tampilkanAlertError(options.notifikasi, response.message);
                }
            },
            error: function (xhr) {
                tampilkanAlertError(options.notifikasi, pesanDariXhr(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    }

    // Muat fragmen HTML ke dalam container dengan penanganan gagal.
    // url relatif terhadap folder fitur ini, kecuali diawali '_Page/' (fragmen milik fitur lain).
    function muatFragmen(container, url, data, pesanGagal, onDone) {
        container.html('<div class="text-muted py-2">Memuat data...</div>');
        $.ajax({
            type: 'POST',
            url: url.indexOf('_Page/') === 0 ? url : BASE_URL + url,
            data: data,
            success: function (html) {
                container.html(html);
                if (typeof onDone === 'function') {
                    onDone();
                }
            },
            error: function () {
                tampilkanAlertError(container, pesanGagal);
            }
        });
    }

    // Muat ulang tabel data alergi beserta metadata paginasi.
    function TabelAllergy() {
        const target = $('#tabel_allergy');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelAllergy.php',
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
                target.removeClass('blur-loading').css('opacity', '1');
                target.html('<tr><td colspan="11" class="text-center text-danger py-4">Gagal memuat data alergi.</td></tr>');
            }
        });
    }

    // ---------- Select2 ----------

    // Select2 berbasis AJAX dengan infinite scroll (10 data per halaman).
    function initSelect2Ajax($select, options) {
        if (!$select.length || typeof $.fn.select2 !== 'function') {
            return;
        }
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        // Dropdown ditempelkan ke form group pembungkus select (bukan modal) agar posisinya tetap di bawah input.
        const $parent = $select.parent().addClass('position-relative allergy-select2');

        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $parent,
            placeholder: options.placeholder,
            allowClear: true,
            tags: options.tags === true,
            language: {
                noResults: function () {
                    return 'Data tidak ditemukan';
                },
                searching: function () {
                    return 'Mencari...';
                },
                loadingMore: function () {
                    return 'Memuat data berikutnya...';
                }
            },
            ajax: {
                url: options.url,
                dataType: 'json',
                delay: 300,
                data: function (params) {
                    const query = { q: params.term || '', page: params.page || 1 };
                    if (typeof options.extraData === 'function') {
                        $.extend(query, options.extraData());
                    }
                    return query;
                },
                processResults: function (data) {
                    return {
                        results: Array.isArray(data.results) ? data.results : [],
                        pagination: { more: !!(data.pagination && data.pagination.more) }
                    };
                },
                cache: true
            }
        });
    }

    // Inisialisasi Select2 dan state awal pada form tambah/edit.
    function initAllergyForm($form) {
        initSelect2Ajax($form.find('.allergy-select-patient'), {
            url: BASE_URL + 'Select2Referensi.php?type=pasien',
            placeholder: 'Cari nama, NIK, atau No.RM...'
        });
        initSelect2Ajax($form.find('.allergy-select-personel'), {
            url: BASE_URL + 'Select2Referensi.php?type=dokter',
            placeholder: 'Pilih dokter...'
        });
        initSelect2Ajax($form.find('.allergy-select-allergen'), {
            url: BASE_URL + 'Select2Referensi.php?type=allergen',
            placeholder: 'Pilih atau ketik nama allergen...',
            tags: true,
            extraData: function () {
                return { category: $form.find('.allergy-select-category').val() || '' };
            }
        });

        // Checkbox SATUSEHAT selalu mulai tidak tercentang; ID Allergy kembali ke nilai awal
        const $code = $form.find('.allergy-satusehat-code');
        $form.find('.allergy-send-satusehat').prop('checked', false);
        $code.prop('readonly', false).val($code.attr('data-original') || '');
    }

    // Isi pilihan kunjungan sesuai pasien terpilih.
    function muatKunjungan($form, patientId) {
        const $encounter = $form.find('.allergy-select-encounter');
        $encounter.empty();
        if (!patientId) {
            $encounter.append(new Option('Pilih pasien terlebih dahulu', '', true, true)).prop('disabled', true);
            return;
        }
        $encounter.append(new Option('Memuat kunjungan...', '', true, true)).prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ListKunjungan.php',
            dataType: 'json',
            data: { patientId: patientId },
            success: function (response) {
                $encounter.empty().append(new Option('Pilih Kunjungan', '', true, true));
                if (response.status === 'success' && Array.isArray(response.encounters)) {
                    response.encounters.forEach(function (item) {
                        $encounter.append(new Option(item.text, String(item.id), false, false));
                    });
                }
                $encounter.prop('disabled', false);
            },
            error: function () {
                $encounter.empty().append(new Option('Gagal memuat kunjungan', '', true, true)).prop('disabled', true);
            }
        });
    }

    // Kosongkan allergen terpilih beserta kode, display, dan system.
    function kosongkanAllergen($form) {
        $form.find('.allergy-select-allergen').val(null).trigger('change');
        $form.find('[name="allergenCode"], [name="allergenDisplay"], [name="allergenSystem"]').val('');
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // ---------- Kembalikan kelas body saat modal ditutup bila masih ada modal lain ----------
    $(document).on('hidden.bs.modal', '.modal', function () {
        if ($('.modal.show').length) {
            $('body').addClass('modal-open');
        }
    });

    // ---------- Menu opsi tabel dipindah ke body agar tidak terpotong overflow ----------
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('allergyDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('allergy-dropdown-menu');
        menu.before(placeholder);
        menu.data('allergyDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('allergyDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('allergyDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('allergyDropdownPlaceholder');
    });

    // ---------- Muat tabel awal dan form tambah ----------
    initAllergyForm($('#ProsesTambah'));
    TabelAllergy();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelAllergy();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelAllergy();
    });

    // ==============================
    // FILTER DATA
    // ==============================
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').trigger('focus');
    });
    $('#ProsesFilter').on('submit', function (event) {
        event.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelAllergy();
    });

    // ==============================
    // INTERAKSI FORM (TAMBAH & EDIT)
    // ==============================

    // Pilih pasien: isi patientId, nama pasien, dan daftar kunjungannya
    $(document).on('select2:select', '.allergy-form .allergy-select-patient', function (event) {
        const data = event.params.data || {};
        const $form = $(this).closest('.allergy-form');
        $form.find('.allergy-patient-id').val(data.patientId || '');
        $form.find('.allergy-patient-name').val(data.name || '');
        muatKunjungan($form, data.patientId || '');
    });
    $(document).on('select2:clear', '.allergy-form .allergy-select-patient', function () {
        const $form = $(this).closest('.allergy-form');
        $form.find('.allergy-patient-id, .allergy-patient-name').val('');
        muatKunjungan($form, '');
    });

    // Ganti kategori: allergen dikosongkan dan pencarian mengikuti kategori baru
    $(document).on('change', '.allergy-form .allergy-select-category', function () {
        const $form = $(this).closest('.allergy-form');
        kosongkanAllergen($form);
        $form.find('.allergy-select-allergen').prop('disabled', !$(this).val());
    });

    // Pilih allergen: isi kode, display, dan system (tetap dapat diubah manual)
    $(document).on('select2:select', '.allergy-form .allergy-select-allergen', function (event) {
        const data = event.params.data || {};
        if (data.code === undefined) {
            return; // allergen baru yang diketik manual: kode/display/system diisi sendiri
        }
        const $form = $(this).closest('.allergy-form');
        $form.find('[name="allergenCode"]').val(data.code || '');
        $form.find('[name="allergenDisplay"]').val(data.display || '');
        $form.find('[name="allergenSystem"]').val(data.system || '');
    });
    $(document).on('select2:clear', '.allergy-form .allergy-select-allergen', function () {
        $(this).closest('.allergy-form').find('[name="allergenCode"], [name="allergenDisplay"], [name="allergenSystem"]').val('');
    });

    // Checkbox kirim SATUSEHAT: ID Allergy dikosongkan dan readonly
    $(document).on('change', '.allergy-form .allergy-send-satusehat', function () {
        const $code = $(this).closest('.allergy-form').find('.allergy-satusehat-code');
        if ($(this).is(':checked')) {
            $code.val('').prop('readonly', true);
        } else {
            $code.prop('readonly', false).val($code.attr('data-original') || '');
        }
    });

    // ==============================
    // TAMBAH DATA ALERGI
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        const $form = $('#ProsesTambah');
        $form[0].reset();
        $form.find('select.select2-hidden-accessible').val(null).trigger('change');
        $form.find('.allergy-patient-id').val('');
        $form.find('.allergy-select-allergen').prop('disabled', true);
        muatKunjungan($form, '');
        $('#NotifikasiTambah').empty();
        initAllergyForm($form);
    });

    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesTambah.php',
            data: new FormData(this),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                $('#ModalTambah').modal('hide');
                tampilkanToastSukses(response.message, response.warning === true);
                $('#ProsesFilter')[0].reset();
                $('#page_filter').val('1');
                TabelAllergy();
            }
        });
    });

    // ==============================
    // DETAIL DATA ALERGI
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'FormDetail.php', { allergyId: $(this).data('id') }, 'Gagal memuat detail data alergi.');
    });

    // ---------- Detail resource AllergyIntolerance SATUSEHAT (klik ID Allergy) ----------
    $(document).on('click', '.modal_detail_satusehat', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'FormDetailSatuSehat.php', { allergyId: $(this).data('id') }, 'Gagal memuat detail Allergy SATUSEHAT.');
    });

    // ---------- Detail pasien (klik No.RM, fragmen fitur Pasien) ----------
    $(document).on('click', '.modal_detail_pasien', function (event) {
        event.preventDefault();
        $('#ModalDetailPasien').modal('show');
        muatFragmen($('#FormDetailPasien'), PATIENT_URL + 'FormDetail.php', { patientId: $(this).attr('data-patient-id') }, 'Gagal memuat detail pasien.');
    });

    // ---------- Detail kunjungan (klik Tgl Kunjungan, fragmen fitur Kunjungan) ----------
    $(document).on('click', '.modal_detail_kunjungan', function (event) {
        event.preventDefault();
        $('#ModalDetailKunjungan').modal('show');
        muatFragmen($('#FormDetailKunjungan'), ENCOUNTER_URL + 'FormDetail.php', { encounterId: $(this).attr('data-encounter-id') }, 'Gagal memuat detail kunjungan.');
    });

    // ==============================
    // EDIT DATA ALERGI
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEdit.php', { allergyId: $(this).data('id') }, 'Gagal memuat form edit data alergi.', function () {
            if ($('#FormEdit [name="allergyId"]').length) {
                initAllergyForm($('#ProsesEdit'));
                $('#ButtonEdit').prop('disabled', false);
            }
        });
    });

    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesEdit.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanToastSukses(response.message, response.warning === true);
                TabelAllergy();
            }
        });
    });

    // ==============================
    // HAPUS DATA ALERGI (PERMANEN)
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapus.php', { allergyId: $(this).data('id') }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="allergyId"]').length);
        });
    });

    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHapus.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelAllergy();
            }
        });
    });

    // ==============================
    // EXPORT (SELURUH DATA)
    // ==============================
    $('#ModalDownload').on('show.bs.modal', function () {
        $('#total_data_export').text('...');
        $('#ButtonExport').prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'CountExport.php',
            dataType: 'json',
            success: function (response) {
                $('#total_data_export').text(response.status === 'success' ? response.formatted : '-');
                $('#ButtonExport').prop('disabled', response.status !== 'success' || response.total < 1);
            },
            error: function () {
                $('#total_data_export').text('-');
            }
        });
    });
    $('#ProsesExport').on('submit', function () {
        setTimeout(function () {
            $('#ModalDownload').modal('hide');
        }, 300);
    });
});

$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/Observation/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi menggunakan Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data referensi pemeriksaan berhasil diperbarui.');
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: 2500 }).show();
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

    // Token CSRF halaman (sama untuk seluruh form fitur ini).
    function tokenCsrf() {
        return $('#ProsesTambah [name="csrf_token"], #ProsesEdit [name="csrf_token"]').first().val() || '';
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
            error: function () {
                tampilkanAlertError(container, pesanGagal);
            }
        });
    }

    // Muat ulang tabel referensi pemeriksaan beserta metadata paginasi.
    function TabelObservation() {
        const target = $('#tabel_observation');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelObservation.php',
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
                target.html('<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data referensi pemeriksaan.</td></tr>');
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
        const $parent = $select.parent().addClass('position-relative observation-select2');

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
                    return { q: params.term || '', page: params.page || 1 };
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
    function initObservationForm($form) {
        initSelect2Ajax($form.find('.observation-select-category'), {
            url: BASE_URL + 'Select2Referensi.php?type=kategori',
            placeholder: 'Pilih atau ketik kategori...',
            tags: true
        });
        initSelect2Ajax($form.find('.observation-select-unit'), {
            url: BASE_URL + 'Select2Referensi.php?type=unit',
            placeholder: 'Pilih atau ketik satuan...',
            tags: true
        });
        terapkanInterpretasi($form, false);
        $form.find('.observation-duplicate-alert').empty();
    }

    // Batasi pilihan interpretasi sesuai tipe hasil (Numeric/Decimal: Range/None, Coded/Boolean: Coded, Text: None).
    function terapkanInterpretasi($form, gantiTipe) {
        const $type = $form.find('.observation-result-type');
        const $interpretation = $form.find('.observation-interpretation');
        const allowedMap = $type.data('allowed') || {};
        const allowed = allowedMap[$type.val()] || null;

        $interpretation.find('option').each(function () {
            const value = $(this).val();
            $(this).prop('disabled', value !== '' && allowed !== null && allowed.indexOf(value) === -1);
        });
        if (allowed && allowed.length === 1) {
            $interpretation.val(allowed[0]);
        } else if (allowed && allowed.indexOf($interpretation.val()) === -1) {
            $interpretation.val(gantiTipe ? '' : $interpretation.val());
        }
    }

    // Cek duplikat nama/kode/display pemeriksaan ke server.
    function cekDuplikat($form, field, value) {
        const target = $form.find('.observation-duplicate-alert[data-duplicate-for="' + field + '"]');
        if (value.length <= 2) {
            target.empty();
            return;
        }
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesCekDuplikat.php',
            dataType: 'json',
            data: {
                csrf_token: tokenCsrf(),
                field: field,
                value: value,
                observationReferenceId: $form.find('[name="observationReferenceId"]').val() || ''
            },
            success: function (response) {
                target.empty();
                if (response.status === 'success' && response.duplicate) {
                    target.append($('<div class="alert alert-danger py-1 px-2 mt-2 mb-0">').append($('<small>').text(response.message)));
                }
            }
        });
    }

    // ---------- Input Angka Range (titik ribuan, koma desimal, tanda minus di depan) ----------

    // Susun ulang angka: titik ribuan otomatis, maksimal 13 digit bulat dan sejumlah digit desimal.
    function formatInputAngka(teks, maxDesimal) {
        const mentah = String(teks || '');
        const negatif = /^\s*-/.test(mentah);
        const bersih = mentah.replace(/[^0-9,]/g, '');
        const posisiKoma = maxDesimal > 0 ? bersih.indexOf(',') : -1;
        let bulat = posisiKoma === -1 ? bersih.replace(/,/g, '') : bersih.slice(0, posisiKoma);
        const desimal = posisiKoma === -1 ? null : bersih.slice(posisiKoma + 1).replace(/,/g, '').slice(0, maxDesimal);

        bulat = bulat.replace(/^0+(?=\d)/, '').slice(0, 13);
        if (bulat === '' && desimal !== null) {
            bulat = '0';
        }
        bulat = bulat.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return (negatif ? '-' : '') + (desimal === null ? bulat : bulat + ',' + desimal);
    }

    // Jumlah digit desimal yang diizinkan (0 untuk tipe hasil Numeric).
    function maxDesimalInput(input) {
        const value = parseInt($(input).attr('data-decimals'), 10);
        return isNaN(value) ? 2 : value;
    }

    // ---------- Referensi Usia / Coded / Range ----------

    // Baca konteks pemeriksaan (flag usia/gender dan daftar kelompok usia) dari fragmen referensi.
    function bacaKonteks(container) {
        const $context = container.find('.observation-ref-context').first();
        let ages = [];
        try {
            ages = JSON.parse($context.attr('data-ages') || '[]');
        } catch (error) {
            ages = [];
        }
        return {
            observationId: $context.attr('data-observation-id') || '',
            allowAge: $context.attr('data-allow-age') === '1',
            allowSex: $context.attr('data-allow-sex') === '1',
            resultType: $context.attr('data-result-type') || '',
            ages: Array.isArray(ages) ? ages : []
        };
    }

    // Siapkan field kelompok usia dan gender pada form coded/range sesuai konteks.
    function siapkanFieldKelompok($form, konteks, ageId, gender) {
        const $ageGroup = $form.find('.ref-age-group');
        const $age = $form.find('.ref-age-select');
        $age.empty().append(new Option('Pilih Kelompok Usia', '', false, false));
        konteks.ages.forEach(function (item) {
            $age.append(new Option(item.text, String(item.id), false, false));
        });
        $age.val(ageId ? String(ageId) : '');
        $ageGroup.toggleClass('d-none', !konteks.allowAge);
        $age.prop('required', konteks.allowAge).prop('disabled', !konteks.allowAge);

        const $gender = $form.find('.ref-gender-select');
        $gender.val(konteks.allowSex ? (gender || 'All') : 'All');
        $gender.find('option').prop('disabled', false);
        if (!konteks.allowSex) {
            $gender.find('option[value!="All"]').prop('disabled', true);
        }
        $form.find('.ref-gender-help').toggleClass('d-none', konteks.allowSex);
    }

    // Buka modal referensi; bila dipanggil dari modal detail, modal detail ditutup terlebih dahulu.
    function bukaModalReferensi(button, modalId, muat) {
        const fromDetail = button.data('from-detail') === 1 || button.data('from-detail') === '1';
        const tampilkan = function () {
            $(modalId).modal('show');
            muat();
        };
        if (fromDetail && $('#ModalDetail').hasClass('show')) {
            $('#ModalDetail').one('hidden.bs.modal', tampilkan).modal('hide');
        } else {
            tampilkan();
        }
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // ---------- Modal berlapis: atur z-index dan kembalikan kelas body saat modal anak ditutup ----------
    $(document).on('show.bs.modal', '.modal-stacked', function (event) {
        if (event.target !== this) {
            return;
        }
        $(this).css('z-index', 1055 + ($('.modal.show').length * 20));
    });
    $(document).on('shown.bs.modal', '.modal-stacked', function (event) {
        if (event.target !== this) {
            return;
        }
        $('.modal-backdrop').last().css('z-index', parseInt($(this).css('z-index'), 10) - 5);
    });
    $(document).on('hidden.bs.modal', '.modal', function () {
        if ($('.modal.show').length) {
            $('body').addClass('modal-open');
        }
    });

    // ---------- Menu opsi tabel dipindah ke body agar tidak terpotong overflow ----------
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('observationDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('observation-dropdown-menu');
        menu.before(placeholder);
        menu.data('observationDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('observationDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('observationDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('observationDropdownPlaceholder');
    });

    // ---------- Muat tabel awal, form tambah, dan filter kategori ----------
    initObservationForm($('#ProsesTambah'));
    initSelect2Ajax($('#filter_category'), {
        url: BASE_URL + 'Select2Referensi.php?type=kategori',
        placeholder: 'Semua Kategori'
    });
    TabelObservation();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelObservation();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelObservation();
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
        TabelObservation();
    });

    // ==============================
    // INTERAKSI FORM (TAMBAH & EDIT)
    // ==============================

    // Pilih kategori: isi kode/display/system; kategori baru (diketik manual) mengosongkan kode/display.
    $(document).on('select2:select', '.observation-form .observation-select-category', function (event) {
        const data = event.params.data || {};
        const $form = $(this).closest('.observation-form');
        const $system = $form.find('[name="categorySystem"]');
        $form.find('[name="categoryCode"]').val(data.code || '');
        $form.find('[name="categoryDisplay"]').val(data.display || '');
        $system.val(data.system || $system.data('default-system') || '');
    });

    // Pilih satuan: isi kode/display/system dari unit_reference; satuan manual memakai system default.
    $(document).on('select2:select', '.observation-form .observation-select-unit', function (event) {
        const data = event.params.data || {};
        const $form = $(this).closest('.observation-form');
        const $system = $form.find('[name="unitSystem"]');
        $form.find('[name="unitCode"]').val(data.code || '');
        $form.find('[name="unitDisplay"]').val(data.display || '');
        $system.val(data.system || $system.data('default-system') || '');
    });
    $(document).on('select2:clear', '.observation-form .observation-select-unit', function () {
        $(this).closest('.observation-form').find('[name="unitCode"], [name="unitDisplay"], [name="unitSystem"]').val('');
    });

    // Tipe hasil menentukan pilihan interpretasi
    $(document).on('change', '.observation-form .observation-result-type', function () {
        terapkanInterpretasi($(this).closest('.observation-form'), true);
    });

    // Validasi duplikat saat mengetik lebih dari 2 karakter (dengan jeda)
    $(document).on('input', '.observation-form input[data-duplicate-field]', function () {
        const $input = $(this);
        const $form = $input.closest('.observation-form');
        clearTimeout($input.data('duplicateTimer'));
        $input.data('duplicateTimer', setTimeout(function () {
            cekDuplikat($form, $input.data('duplicate-field'), $.trim($input.val()));
        }, 400));
    });

    // ==============================
    // TAMBAH REFERENSI PEMERIKSAAN
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        const $form = $('#ProsesTambah');
        $form[0].reset();
        $form.find('select.select2-hidden-accessible').val(null).trigger('change');
        $('#NotifikasiTambah').empty();
        initObservationForm($form);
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
                tampilkanToastSukses(response.message);
                $('#ProsesFilter')[0].reset();
                $('#filter_category').val(null).trigger('change');
                $('#page_filter').val('1');
                TabelObservation();
            }
        });
    });

    // ==============================
    // DETAIL REFERENSI PEMERIKSAAN
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'FormDetail.php', { observationReferenceId: $(this).data('id') }, 'Gagal memuat detail referensi pemeriksaan.');
    });

    // ==============================
    // EDIT REFERENSI PEMERIKSAAN
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEdit.php', { observationReferenceId: $(this).data('id') }, 'Gagal memuat form edit referensi pemeriksaan.', function () {
            if ($('#FormEdit [name="observationReferenceId"]').length) {
                initObservationForm($('#ProsesEdit'));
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
                tampilkanToastSukses(response.message);
                TabelObservation();
            }
        });
    });

    // ==============================
    // HAPUS REFERENSI PEMERIKSAAN
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapus.php', { observationReferenceId: $(this).data('id') }, 'Gagal memuat data penghapusan.', function () {
            const state = $('#FormHapus .observation-delete-state');
            const isHard = state.attr('data-mode') === 'hard';
            $('#ModalHapusLabel').html(isHard
                ? '<i class="bi bi-trash3"></i> Hapus Permanen Referensi Pemeriksaan'
                : '<i class="bi bi-trash"></i> Hapus Referensi Pemeriksaan');
            $('#ButtonHapus').html(isHard ? '<i class="bi bi-check"></i> Ya, Hapus Permanen' : '<i class="bi bi-check"></i> Ya, Hapus');
            $('#ButtonHapus').prop('disabled', !state.length || state.attr('data-blocked') === '1');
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
                TabelObservation();
            }
        });
    });

    // ==============================
    // EXPORT (MENGIKUTI FILTER AKTIF)
    // ==============================
    $('#ModalDownload').on('show.bs.modal', function () {
        const $filter = $('#ProsesFilter');
        const $export = $('#ProsesExport');
        ['keyword', 'category', 'resultType', 'InterpretationType', 'status', 'OrderBy', 'ShortBy'].forEach(function (name) {
            $export.find('[name="' + name + '"]').val($filter.find('[name="' + name + '"]').val() || '');
        });
        $('#total_data_export').text('...');
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'CountExport.php',
            dataType: 'json',
            data: $filter.serialize(),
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

    // ==============================
    // REFERENSI KELOMPOK USIA
    // ==============================
    let usiaObservationId = 0;

    function muatReferensiUsia() {
        muatFragmen($('#FormReferensiUsia'), 'FormReferensiUsia.php', { observationReferenceId: usiaObservationId }, 'Gagal memuat daftar kelompok usia.');
    }

    $(document).on('click', '.modal_ref_usia', function (event) {
        event.preventDefault();
        usiaObservationId = $(this).data('id');
        bukaModalReferensi($(this), '#ModalReferensiUsia', muatReferensiUsia);
    });

    // Buka form tambah atau edit kelompok usia
    $(document).on('click', '.ref-usia-add, .ref-usia-edit', function () {
        const button = $(this);
        const isEdit = button.hasClass('ref-usia-edit');
        $('#ProsesReferensiUsia')[0].reset();
        $('#NotifikasiUsia').empty();
        $('#usia_action').val(isEdit ? 'update' : 'create');
        $('#usia_observation_id').val(button.data('observation-id'));
        $('#usia_id').val(isEdit ? button.data('id') : '');
        $('#ModalFormUsiaLabel').html(isEdit
            ? '<i class="bi bi-pencil-square"></i> Edit Kelompok Usia'
            : '<i class="bi bi-plus"></i> Tambah Kelompok Usia');
        if (isEdit) {
            $('#usia_category').val(button.attr('data-category') || '');
            $('#usia_min').val(button.attr('data-min') || '');
            $('#usia_max').val(button.attr('data-max') || '');
            $('#usia_unit').val(button.attr('data-unit') || 'Year');
        }
        $('#ModalFormUsia').modal('show');
    });

    $('#ProsesReferensiUsia').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesReferensiUsia.php',
            data: new FormData(this),
            button: $('#ButtonUsia'),
            notifikasi: $('#NotifikasiUsia'),
            onSuccess: function (response) {
                $('#ModalFormUsia').modal('hide');
                tampilkanToastSukses(response.message);
                muatReferensiUsia();
                TabelObservation();
            }
        });
    });

    // ==============================
    // REFERENSI CODED
    // ==============================
    let codedObservationId = 0;

    function muatReferensiCoded() {
        muatFragmen($('#FormReferensiCoded'), 'FormReferensiCoded.php', { observationReferenceId: codedObservationId }, 'Gagal memuat daftar nilai coded.');
    }

    $(document).on('click', '.modal_ref_coded', function (event) {
        event.preventDefault();
        codedObservationId = $(this).data('id');
        bukaModalReferensi($(this), '#ModalReferensiCoded', muatReferensiCoded);
    });

    // Buka form tambah atau edit nilai coded
    $(document).on('click', '.ref-coded-add, .ref-coded-edit', function () {
        const button = $(this);
        const isEdit = button.hasClass('ref-coded-edit');
        const $form = $('#ProsesReferensiCoded');
        $form[0].reset();
        $('#NotifikasiCoded').empty();
        $('#coded_action').val(isEdit ? 'update' : 'create');
        $('#coded_observation_id').val(button.data('observation-id'));
        $('#coded_id').val(isEdit ? button.data('id') : '');
        $('#ModalFormCodedLabel').html(isEdit
            ? '<i class="bi bi-pencil-square"></i> Edit Nilai Coded'
            : '<i class="bi bi-plus"></i> Tambah Nilai Coded');
        siapkanFieldKelompok($form, bacaKonteks($('#FormReferensiCoded')), isEdit ? button.attr('data-age-id') : '', isEdit ? button.attr('data-gender') : 'All');
        if (isEdit) {
            $('#coded_value').val(button.attr('data-value') || '');
            $('#coded_label').val(button.attr('data-label') || '');
            $('#coded_display').val(button.attr('data-display') || '');
            $('#coded_code').val(button.attr('data-code') || '');
            $('#coded_system').val(button.attr('data-system') || '');
            $('#coded_normal').prop('checked', button.attr('data-normal') === '1');
        }
        $('#coded_system_suggest').addClass('d-none');
        $('#ModalFormCoded').modal('show');
    });

    // ---------- Pilihan cepat System nilai coded (klik 2x pada input) ----------
    $('#coded_system').on('dblclick', function () {
        $('#coded_system_suggest').removeClass('d-none');
    });
    $('#coded_system_suggest').on('click', '[data-system]', function () {
        $('#coded_system').val($(this).attr('data-system')).trigger('focus');
        $('#coded_system_suggest').addClass('d-none');
    });
    $('#coded_system').on('keydown', function (event) {
        if (event.key === 'Escape' && !$('#coded_system_suggest').hasClass('d-none')) {
            event.stopPropagation(); // tutup daftar saja, bukan modal
            $('#coded_system_suggest').addClass('d-none');
        }
    });
    // Klik di luar input dan daftar menutup daftar pilihan
    $(document).on('mousedown', function (event) {
        if (!$(event.target).closest('#coded_system, #coded_system_suggest').length) {
            $('#coded_system_suggest').addClass('d-none');
        }
    });

    $('#ProsesReferensiCoded').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesReferensiCoded.php',
            data: new FormData(this),
            button: $('#ButtonCoded'),
            notifikasi: $('#NotifikasiCoded'),
            onSuccess: function (response) {
                $('#ModalFormCoded').modal('hide');
                tampilkanToastSukses(response.message);
                muatReferensiCoded();
                TabelObservation();
            }
        });
    });

    // ==============================
    // REFERENSI RANGE (NILAI RUJUKAN)
    // ==============================
    let rangeObservationId = 0;

    function muatReferensiRange() {
        muatFragmen($('#FormReferensiRange'), 'FormReferensiRange.php', { observationReferenceId: rangeObservationId }, 'Gagal memuat daftar nilai rujukan.');
    }

    // Operator menentukan nilai yang dipakai: Less = maksimum, More = minimum, Between = keduanya.
    function terapkanOperatorRange() {
        const operator = $('#range_operator').val();
        const pakaiMin = operator !== 'Less';
        const pakaiMax = operator !== 'More';
        $('#range_min_group').toggleClass('d-none', !pakaiMin);
        $('#range_max_group').toggleClass('d-none', !pakaiMax);
        $('#range_min').prop('required', pakaiMin);
        $('#range_max').prop('required', pakaiMax);
        if (!pakaiMin) {
            $('#range_min').val('');
        }
        if (!pakaiMax) {
            $('#range_max').val('');
        }
    }

    $(document).on('click', '.modal_ref_range', function (event) {
        event.preventDefault();
        rangeObservationId = $(this).data('id');
        bukaModalReferensi($(this), '#ModalReferensiRange', muatReferensiRange);
    });

    // Buka form tambah atau edit nilai rujukan
    $(document).on('click', '.ref-range-add, .ref-range-edit', function () {
        const button = $(this);
        const isEdit = button.hasClass('ref-range-edit');
        const $form = $('#ProsesReferensiRange');
        const konteks = bacaKonteks($('#FormReferensiRange'));
        const isNumeric = konteks.resultType === 'Numeric';

        $form[0].reset();
        $('#NotifikasiRange').empty();
        $('#range_action').val(isEdit ? 'update' : 'create');
        $('#range_observation_id').val(button.data('observation-id'));
        $('#range_id').val(isEdit ? button.data('id') : '');
        $('#ModalFormRangeLabel').html(isEdit
            ? '<i class="bi bi-pencil-square"></i> Edit Nilai Rujukan'
            : '<i class="bi bi-plus"></i> Tambah Nilai Rujukan');
        siapkanFieldKelompok($form, konteks, isEdit ? button.attr('data-age-id') : '', isEdit ? button.attr('data-gender') : 'All');

        // Tipe hasil Numeric hanya menerima bilangan bulat
        $('#range_min, #range_max').attr('data-decimals', isNumeric ? '0' : '2');
        $('#range_number_help').text(isNumeric
            ? 'Bilangan bulat (tipe hasil Numeric). Titik ribuan otomatis.'
            : 'Titik ribuan otomatis, koma untuk desimal (maksimal 2 digit).');

        if (isEdit) {
            $('#range_operator').val(button.attr('data-operator') || 'Between');
            $('#range_min').val(button.attr('data-min') || '');
            $('#range_max').val(button.attr('data-max') || '');
            $('#range_label').val(button.attr('data-label') || '');
            $('#range_display').val(button.attr('data-display') || '');
            $('#range_code').val(button.attr('data-code') || '');
            $('#range_system').val(button.attr('data-system') || '');
            $('#range_conclusion').val(button.attr('data-conclusion') || '');
            $('#range_normal').prop('checked', button.attr('data-normal') === '1');
        }
        terapkanOperatorRange();
        $('#ModalFormRange').modal('show');
    });

    $('#range_operator').on('change', terapkanOperatorRange);

    // Pilihan cepat interpretasi v3-ObservationInterpretation
    $('#range_quick').on('change', function () {
        const option = $(this).find('option:selected');
        const code = $(this).val();
        if (!code) {
            return;
        }
        $('#range_label').val(option.data('label') || '');
        $('#range_display').val(option.data('display') || '');
        $('#range_code').val(code);
        $('#range_system').val($('#range_system').data('default-system') || '');
        $('#range_normal').prop('checked', code === 'N');
        if (!$.trim($('#range_conclusion').val())) {
            $('#range_conclusion').val(code === 'N' ? 'Normal' : 'Abnormal');
        }
    });

    $('#ProsesReferensiRange').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesReferensiRange.php',
            data: new FormData(this),
            button: $('#ButtonRange'),
            notifikasi: $('#NotifikasiRange'),
            onSuccess: function (response) {
                $('#ModalFormRange').modal('hide');
                tampilkanToastSukses(response.message);
                muatReferensiRange();
                TabelObservation();
            }
        });
    });

    // Cegah karakter selain angka, titik, koma, dan minus sejak diketik.
    $(document).on('beforeinput', '.observation-number-input', function (event) {
        const data = event.originalEvent && event.originalEvent.data;
        if (data && /[^0-9.,-]/.test(data)) {
            event.preventDefault();
        }
    });

    // Format ulang setiap perubahan (termasuk tempel) dan jaga posisi kursor berdasarkan jumlah digit/koma di depannya.
    $(document).on('input', '.observation-number-input', function () {
        const input = this;
        const lama = input.value;
        const kursor = input.selectionStart === null ? lama.length : input.selectionStart;
        const penandaKursor = lama.slice(0, kursor).replace(/[^0-9,-]/g, '').length;
        const baru = formatInputAngka(lama, maxDesimalInput(input));
        if (baru === lama) {
            return;
        }
        input.value = baru;

        let posisi = 0;
        let hitung = 0;
        while (posisi < baru.length && hitung < penandaKursor) {
            if (/[0-9,-]/.test(baru.charAt(posisi))) {
                hitung++;
            }
            posisi++;
        }
        if (document.activeElement === input) {
            input.setSelectionRange(posisi, posisi);
        }
    });

    // ==============================
    // HAPUS KELOMPOK USIA / CODED / RANGE
    // ==============================
    let hapusReferensi = null;

    $(document).on('click', '.ref-usia-delete, .ref-coded-delete, .ref-range-delete', function () {
        const button = $(this);
        const preview = $('#hapus_referensi_preview').empty();
        const linked = $('#hapus_referensi_linked').addClass('d-none').empty();
        const baris = function (label, nilai) {
            preview.append($('<div class="row mb-2">').append(
                $('<div class="col-sm-4 text-muted">').text(label),
                $('<div class="col-sm-8 text-break">').text(nilai || '-')
            ));
        };

        if (button.hasClass('ref-usia-delete')) {
            hapusReferensi = { url: 'ProsesReferensiUsia.php', idField: 'observationReferenceAgeId', muat: muatReferensiUsia };
            $('#ModalHapusReferensiLabel').html('<i class="bi bi-trash"></i> Hapus Kelompok Usia');
            baris('Kelompok Usia', button.attr('data-label'));
            const jumlah = parseInt(button.attr('data-linked'), 10) || 0;
            if (jumlah > 0) {
                linked.removeClass('d-none').text(jumlah + ' nilai coded/range yang terikat pada kelompok usia ini ikut terhapus.');
            }
        } else if (button.hasClass('ref-coded-delete')) {
            hapusReferensi = { url: 'ProsesReferensiCoded.php', idField: 'observationReferenceCodedId', muat: muatReferensiCoded };
            $('#ModalHapusReferensiLabel').html('<i class="bi bi-trash"></i> Hapus Nilai Coded');
            baris('Kelompok Usia', button.attr('data-age-text'));
            baris('Gender', button.attr('data-gender'));
            baris('Nilai', button.attr('data-value'));
            baris('Label', button.attr('data-label'));
        } else {
            hapusReferensi = { url: 'ProsesReferensiRange.php', idField: 'observationResultRangeId', muat: muatReferensiRange };
            $('#ModalHapusReferensiLabel').html('<i class="bi bi-trash"></i> Hapus Nilai Rujukan');
            baris('Kelompok', button.attr('data-group-text'));
            baris('Nilai', button.attr('data-range-text'));
            baris('Label', button.attr('data-label'));
        }
        hapusReferensi.id = button.data('id');
        hapusReferensi.observationId = button.data('observation-id');
        $('#NotifikasiHapusReferensi').empty();
        $('#ModalHapusReferensi').modal('show');
    });

    $('#ProsesHapusReferensi').on('submit', function (event) {
        event.preventDefault();
        if (!hapusReferensi) {
            return;
        }
        const state = hapusReferensi;
        const data = new FormData(this);
        data.append('action', 'delete');
        data.append('observationReferenceId', state.observationId);
        data.append(state.idField, state.id);
        kirimForm({
            url: state.url,
            data: data,
            button: $('#ButtonHapusReferensi'),
            notifikasi: $('#NotifikasiHapusReferensi'),
            onSuccess: function (response) {
                $('#ModalHapusReferensi').modal('hide');
                tampilkanToastSukses(response.message);
                state.muat();
                TabelObservation();
            }
        });
    });
});

$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/Medication/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
    const DROPZONE_TEXT = 'Seret file Excel ke sini atau klik untuk memilih';

    // Konteks form yang sedang menambah ingredient (form tambah atau form edit)
    let activeIngredientForm = null;

    // Tampilkan notifikasi menggunakan Bootstrap Toast dari index.php (kuning bila peringatan).
    function tampilkanToastSukses(pesan, isWarning) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).toggleClass('text-bg-success', !isWarning).toggleClass('text-bg-warning', !!isWarning);
        $('#toastMessage').text(pesan || 'Data obat & alkes berhasil diperbarui.');
        // Peringatan ditampilkan lebih lama agar sempat dibaca
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: isWarning ? 8000 : 2500 }).show();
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

    // Muat ulang tabel obat & alkes beserta metadata paginasi.
    function TabelMedication() {
        const target = $('#tabel_medication');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelMedication.php',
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
                target.html('<tr><td colspan="11" class="text-center text-danger py-4">Gagal memuat data obat &amp; alkes.</td></tr>');
            }
        });
    }

    // ---------- Select2 ----------

    // Select2 berbasis AJAX dengan infinite scroll; pesan dari server ditampilkan saat hasil kosong.
    function initSelect2Ajax($select, options) {
        if (!$select.length || typeof $.fn.select2 !== 'function') {
            return;
        }
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        // Dropdown ditempelkan ke form group pembungkus select (bukan modal) agar posisinya tetap di bawah input.
        const $parent = $select.parent().addClass('position-relative medication-select2');

        let pesanTerakhir = '';
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $parent,
            placeholder: options.placeholder,
            allowClear: true,
            tags: options.tags === true,
            minimumInputLength: options.minimumInputLength || 0,
            language: {
                inputTooShort: function () {
                    return 'Ketik minimal ' + (options.minimumInputLength || 0) + ' karakter...';
                },
                noResults: function () {
                    return pesanTerakhir || 'Data tidak ditemukan';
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
                delay: options.delay || 300,
                data: function (params) {
                    return $.extend({ q: params.term || '', page: params.page || 1 }, options.params ? options.params() : {});
                },
                processResults: function (data) {
                    pesanTerakhir = data && data.message ? data.message : '';
                    return {
                        results: Array.isArray(data.results) ? data.results : [],
                        pagination: { more: !!(data.pagination && data.pagination.more) }
                    };
                },
                cache: true
            }
        });
    }

    // Inisialisasi seluruh Select2 dan state awal pada form tambah/edit obat.
    function initMedicationForm($form) {
        initSelect2Ajax($form.find('.medication-select-category'), {
            url: BASE_URL + 'Select2Referensi.php?type=kategori',
            placeholder: 'Pilih atau ketik kategori...',
            tags: true
        });
        initSelect2Ajax($form.find('.medication-select-kfa'), {
            url: BASE_URL + 'Select2SatuSehat.php?type=kfa',
            placeholder: 'Cari nama obat/alkes atau kandungan...',
            minimumInputLength: 3,
            delay: 600,
            params: function () {
                return { group: $form.find('[name="medicationGroup"]').val() || '' };
            }
        });
        initSelect2Ajax($form.find('.medication-select-form'), {
            url: BASE_URL + 'Select2Referensi.php?type=sediaan',
            placeholder: 'Cari nama sediaan...'
        });
        initSelect2Ajax($form.find('.medication-select-manufacturer'), {
            url: BASE_URL + 'Select2SatuSehat.php?type=manufacturer',
            placeholder: 'Cari nama manufaktur...',
            minimumInputLength: 3,
            delay: 600
        });
        // Satuan default (hanya pada form tambah): referensi sediaan atau input manual
        initSelect2Ajax($form.find('.medication-select-unit'), {
            url: BASE_URL + 'Select2Referensi.php?type=sediaan',
            placeholder: 'Pilih atau ketik satuan...',
            tags: true
        });

        renderIngredients($form);
        terapkanStateGroup($form, false);
        // Checkbox SATUSEHAT mengikuti nilai awal dari server (tercentang bila ID Medication sudah ada)
        const $send = $form.find('.medication-send-satusehat');
        $send.prop('checked', $send.prop('defaultChecked') === true);
        $form.find('[name="satuSehatCode"]').prop('disabled', $send.is(':checked'));
        $form.find('.medication-duplicate-alert').empty();
    }

    // ---------- Input Angka (titik ribuan, koma desimal) ----------

    // Susun ulang angka: titik ribuan otomatis, satu koma desimal, maksimal 13 digit bulat dan 2 digit desimal.
    function formatInputAngka(teks) {
        const bersih = String(teks || '').replace(/[^0-9,]/g, '');
        const posisiKoma = bersih.indexOf(',');
        let bulat = posisiKoma === -1 ? bersih : bersih.slice(0, posisiKoma);
        const desimal = posisiKoma === -1 ? null : bersih.slice(posisiKoma + 1).replace(/,/g, '').slice(0, 2);

        bulat = bulat.replace(/^0+(?=\d)/, '').slice(0, 13);
        if (bulat === '' && desimal !== null) {
            bulat = '0';
        }
        bulat = bulat.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return desimal === null ? bulat : bulat + ',' + desimal;
    }

    // Cegah karakter selain angka, titik, dan koma sejak diketik.
    $(document).on('beforeinput', '.medication-number-input', function (event) {
        const data = event.originalEvent && event.originalEvent.data;
        if (data && /[^0-9.,]/.test(data)) {
            event.preventDefault();
        }
    });

    // Format ulang setiap perubahan (termasuk tempel) dan jaga posisi kursor berdasarkan jumlah digit/koma di depannya.
    $(document).on('input', '.medication-number-input', function () {
        const input = this;
        const lama = input.value;
        const kursor = input.selectionStart === null ? lama.length : input.selectionStart;
        const penandaKursor = lama.slice(0, kursor).replace(/[^0-9,]/g, '').length;
        const baru = formatInputAngka(lama);
        if (baru === lama) {
            return;
        }
        input.value = baru;

        let posisi = 0;
        let hitung = 0;
        while (posisi < baru.length && hitung < penandaKursor) {
            if (/[0-9,]/.test(baru.charAt(posisi))) {
                hitung++;
            }
            posisi++;
        }
        if (document.activeElement === input) {
            input.setSelectionRange(posisi, posisi);
        }
    });

    // ---------- State Group, Tipe Racikan, dan Ingredient ----------

    // Group Alkes memaksa tipe NC; display & system racikan menjadi readonly.
    // Saat group berpindah dari Alkes, tipe dikembalikan ke default "Tidak Ditentukan".
    function terapkanStateGroup($form, gantiGroup) {
        const isDevice = $form.find('[name="medicationGroup"]').val() === 'Device';
        const $type = $form.find('.medication-type-code');
        const $display = $form.find('[name="medicationTypeDisplay"]');
        const $system = $form.find('[name="medicationTypeSystem"]');

        if (isDevice) {
            $type.val('NC');
            isiTipeRacikan($form);
        } else if (gantiGroup && $type.prop('disabled')) {
            $type.val('');
            isiTipeRacikan($form);
        }
        $type.prop('disabled', isDevice);
        $display.prop('readonly', isDevice);
        $system.prop('readonly', isDevice);
        terapkanStateIngredient($form);
    }

    // Isi display dan system sesuai kode tipe racikan yang dipilih.
    function isiTipeRacikan($form) {
        const $option = $form.find('.medication-type-code option:selected');
        const $system = $form.find('[name="medicationTypeSystem"]');
        if ($option.val()) {
            $form.find('[name="medicationTypeDisplay"]').val($option.data('display') || '');
            $system.val($system.data('default-system') || '');
        } else {
            $form.find('[name="medicationTypeDisplay"]').val('');
            $system.val('');
        }
    }

    // Bagian ingredient hanya aktif untuk obat racikan (SD atau EP).
    function terapkanStateIngredient($form) {
        const isCompound = $form.find('[name="medicationGroup"]').val() === 'Medication'
            && ['SD', 'EP'].indexOf($form.find('.medication-type-code').val()) !== -1;
        $form.find('.medication-ingredient-section').toggleClass('d-none', !isCompound);
        $form.find('.medication-add-ingredient').prop('disabled', !isCompound);
    }

    // Baca daftar ingredient dari input JSON tersembunyi.
    function bacaIngredients($form) {
        const raw = $form.find('.medication-ingredient-input').val();
        if (!raw) {
            return [];
        }
        try {
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    // Simpan daftar ingredient ke input JSON tersembunyi lalu render ulang tabel.
    function simpanIngredients($form, list) {
        $form.find('.medication-ingredient-input').val(list.length ? JSON.stringify(list) : '');
        renderIngredients($form);
    }

    // Render tabel ingredient pada form (multiple form).
    function renderIngredients($form) {
        const tbody = $form.find('.medication-ingredient-list').empty();
        const list = bacaIngredients($form);
        if (!list.length) {
            tbody.append($('<tr>').append($('<td colspan="6" class="text-center text-muted">').text('Belum ada ingredient.')));
            return;
        }
        list.forEach(function (item, index) {
            const row = $('<tr>');
            row.append($('<td class="text-center">').text(index + 1));
            row.append($('<td>').text(item.kode_kfa || '-'));
            row.append($('<td>').text(item.nama_kfa || '-'));
            row.append($('<td>').text((item.jumlah_numerator || '') + ' ' + (item.kode_numerator || '')));
            row.append($('<td>').text((item.jumlah_denominator || '') + ' ' + (item.kode_denominator || '')));
            row.append($('<td class="text-center">').append(
                $('<button type="button" class="btn btn-sm btn-outline-danger medication-remove-ingredient" title="Hapus ingredient">')
                    .attr('data-index', index)
                    .append('<i class="bi bi-trash" aria-hidden="true"></i>')
            ));
            tbody.append(row);
        });
    }

    // ---------- Validasi Duplikat ----------

    // Cek duplikat ke server; alert-danger ditampilkan di bawah field bila duplikat.
    function cekDuplikat($form, field, value) {
        const target = $form.find('.medication-duplicate-alert[data-duplicate-for="' + field + '"]');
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
                medicationId: $form.find('[name="medicationId"]').val() || 0
            },
            success: function (response) {
                target.empty();
                if (response.status === 'success' && response.duplicate) {
                    target.append($('<div class="alert alert-danger py-1 px-2 mt-2 mb-0">').append($('<small>').text(response.message)));
                }
            }
        });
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
        if (!menu.length || menu.data('medicationDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('medication-dropdown-menu');
        menu.before(placeholder);
        menu.data('medicationDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('medicationDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('medicationDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('medicationDropdownPlaceholder');
    });

    // ---------- Muat tabel awal dan form tambah ----------
    initMedicationForm($('#ProsesTambah'));
    TabelMedication();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelMedication();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelMedication();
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
        TabelMedication();
    });

    // ==============================
    // INTERAKSI FORM OBAT (TAMBAH & EDIT)
    // ==============================
    $(document).on('change', '.medication-form [name="medicationGroup"]', function () {
        terapkanStateGroup($(this).closest('.medication-form'), true);
    });

    $(document).on('change', '.medication-form .medication-type-code', function () {
        const $form = $(this).closest('.medication-form');
        isiTipeRacikan($form);
        terapkanStateIngredient($form);
    });

    // Pilih KFA: isi display, system, dan nama manufaktur bila tersedia pada data KFA
    $(document).on('select2:select', '.medication-form .medication-select-kfa', function (event) {
        const $form = $(this).closest('.medication-form');
        const data = event.params.data || {};
        $form.find('[name="kfaDisplay"]').val(data.display || '');
        $form.find('[name="kfaSystem"]').val(data.system || '');
        if (data.manufacturer) {
            $form.find('[name="manufacturerName"]').val(data.manufacturer);
        }
        cekDuplikat($form, 'kfaCode', String(data.id || ''));
    });
    $(document).on('select2:clear', '.medication-form .medication-select-kfa', function () {
        const $form = $(this).closest('.medication-form');
        $form.find('[name="kfaDisplay"], [name="kfaSystem"]').val('');
        $form.find('.medication-duplicate-alert[data-duplicate-for="kfaCode"]').empty();
    });

    // Pilih sediaan: isi kode, display, dan system dari referensi
    $(document).on('select2:select', '.medication-form .medication-select-form', function (event) {
        const $form = $(this).closest('.medication-form');
        const data = event.params.data || {};
        $form.find('[name="medicationFormCode"]').val(data.code || '');
        $form.find('[name="medicationFormDisplay"]').val(data.display || '');
        $form.find('[name="medicationFormSystem"]').val(data.system || '');
    });
    $(document).on('select2:clear', '.medication-form .medication-select-form', function () {
        $(this).closest('.medication-form').find('[name="medicationFormCode"], [name="medicationFormDisplay"], [name="medicationFormSystem"]').val('');
    });

    // Pilih manufaktur: isi nama manufaktur
    $(document).on('select2:select', '.medication-form .medication-select-manufacturer', function (event) {
        const data = event.params.data || {};
        $(this).closest('.medication-form').find('[name="manufacturerName"]').val(data.name || '');
    });

    // Generate kode lokal sesuai group
    $(document).on('click', '.medication-form .medication-generate-code', function () {
        const $form = $(this).closest('.medication-form');
        const button = $(this);
        const buttonText = button.html();
        const notifikasi = $form.find('.medication-duplicate-alert[data-duplicate-for="medicationLocalCode"]');

        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesGenerateKode.php',
            dataType: 'json',
            data: { csrf_token: tokenCsrf(), medicationGroup: $form.find('[name="medicationGroup"]').val() || '' },
            success: function (response) {
                if (response.status === 'success') {
                    notifikasi.empty();
                    $form.find('[name="medicationLocalCode"]').val(response.code);
                } else {
                    tampilkanAlertError(notifikasi, response.message);
                }
            },
            error: function (xhr) {
                tampilkanAlertError(notifikasi, pesanDariXhr(xhr, 'Gagal membuat kode.'));
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // Validasi duplikat saat mengetik lebih dari 2 karakter (dengan jeda)
    $(document).on('input', '.medication-form input[data-duplicate-field]', function () {
        const $input = $(this);
        const $form = $input.closest('.medication-form');
        clearTimeout($input.data('duplicateTimer'));
        $input.data('duplicateTimer', setTimeout(function () {
            cekDuplikat($form, $input.data('duplicate-field'), $.trim($input.val()));
        }, 400));
    });

    // Checkbox kirim SATUSEHAT: ID Medication tidak dapat diisi manual
    $(document).on('change', '.medication-form .medication-send-satusehat', function () {
        const $form = $(this).closest('.medication-form');
        const checked = $(this).is(':checked');
        $form.find('[name="satuSehatCode"]').prop('disabled', checked);
        if (checked) {
            $form.find('.medication-duplicate-alert[data-duplicate-for="satuSehatCode"]').empty();
        }
    });

    // Hapus satu ingredient dari daftar
    $(document).on('click', '.medication-form .medication-remove-ingredient', function () {
        const $form = $(this).closest('.medication-form');
        const list = bacaIngredients($form);
        list.splice(parseInt($(this).attr('data-index'), 10), 1);
        simpanIngredients($form, list);
    });

    // ==============================
    // MODAL INGREDIENT (BERLAPIS)
    // ==============================
    initSelect2Ajax($('#ingredient_kfa'), {
        url: BASE_URL + 'Select2SatuSehat.php?type=ingredient',
        placeholder: 'Cari nama zat kandungan...',
        minimumInputLength: 3,
        delay: 600
    });
    initSelect2Ajax($('#ingredient_numerator'), {
        url: BASE_URL + 'Select2Referensi.php?type=numerator',
        placeholder: 'Pilih satuan numerator...'
    });
    initSelect2Ajax($('#ingredient_denominator'), {
        url: BASE_URL + 'Select2Referensi.php?type=denominator',
        placeholder: 'Pilih satuan denominator...'
    });

    $(document).on('click', '.medication-form .medication-add-ingredient', function () {
        activeIngredientForm = $(this).closest('.medication-form');
        $('#ModalIngredient').modal('show');
    });

    $('#ModalIngredient').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        $('#ProsesIngredient')[0].reset();
        $('#ingredient_kfa, #ingredient_numerator, #ingredient_denominator').val(null).trigger('change');
        $('#NotifikasiIngredient').empty();
    });

    $('#ProsesIngredient').on('submit', function (event) {
        event.preventDefault();
        const notifikasi = $('#NotifikasiIngredient');
        const kfa = $('#ingredient_kfa').select2('data')[0];
        const numerator = $('#ingredient_numerator').select2('data')[0];
        const denominator = $('#ingredient_denominator').select2('data')[0];
        const jumlahNumerator = $.trim($('#ingredient_numerator_amount').val());
        const jumlahDenominator = $.trim($('#ingredient_denominator_amount').val());

        if (!activeIngredientForm || !kfa || !numerator || !denominator || !(parseFloat(jumlahNumerator) > 0) || !(parseFloat(jumlahDenominator) > 0)) {
            tampilkanAlertError(notifikasi, 'Lengkapi zat kandungan, jumlah, dan satuan numerator/denominator.');
            return;
        }

        const list = bacaIngredients(activeIngredientForm);
        if (list.some(function (item) { return item.kode_kfa === String(kfa.id); })) {
            tampilkanAlertError(notifikasi, 'Zat kandungan tersebut sudah ada pada daftar ingredient.');
            return;
        }
        list.push({
            kode_kfa: String(kfa.id),
            nama_kfa: kfa.name || kfa.text,
            kode_numerator: numerator.code,
            nama_numerator: numerator.name,
            jumlah_numerator: jumlahNumerator,
            kode_denominator: denominator.code,
            nama_denominator: denominator.name,
            jumlah_denominator: jumlahDenominator
        });
        simpanIngredients(activeIngredientForm, list);
        $('#ModalIngredient').modal('hide');
    });

    // ==============================
    // TAMBAH OBAT & ALKES
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        const $form = $('#ProsesTambah');
        $form[0].reset();
        $form.find('select.select2-hidden-accessible').val(null).trigger('change');
        $form.find('.medication-ingredient-input').val('');
        $('#NotifikasiTambah').empty();
        initMedicationForm($form);
    });
    $('#ModalTambah').on('shown.bs.modal', function (event) {
        if (event.target === this) {
            $('#add_medicationGroup').trigger('focus');
        }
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
                TabelMedication();
            }
        });
    });

    // ==============================
    // DETAIL OBAT & ALKES
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'FormDetail.php', { medicationId: $(this).data('id') }, 'Gagal memuat detail obat/alkes.');
    });

    // Detail resource Medication dari SATUSEHAT (klik ID Medication pada tabel)
    $(document).on('click', '.modal_detail_satusehat', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'FormDetailSatuSehat.php', { medicationId: $(this).data('id') }, 'Gagal memuat detail Medication SATUSEHAT.');
    });

    // ==============================
    // EDIT OBAT & ALKES
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEdit.php', { medicationId: $(this).data('id') }, 'Gagal memuat form edit obat/alkes.', function () {
            if ($('#FormEdit [name="medicationId"]').length) {
                initMedicationForm($('#ProsesEdit'));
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
                TabelMedication();
            }
        });
    });

    // ==============================
    // HAPUS (SOFT & HARD)
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapus.php', { medicationId: $(this).data('id'), mode: 'soft' }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="medicationId"]').length);
        });
    });

    $(document).on('click', '.modal_hapus_permanen', function (event) {
        event.preventDefault();
        $('#NotifikasiHapusPermanen').empty();
        $('#ButtonHapusPermanen').prop('disabled', true);
        $('#ModalHapusPermanen').modal('show');
        muatFragmen($('#FormHapusPermanen'), 'FormHapus.php', { medicationId: $(this).data('id'), mode: 'hard' }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapusPermanen').prop('disabled', !$('#FormHapusPermanen [name="medicationId"]').length);
        });
    });

    $('#ProsesHapus, #ProsesHapusPermanen').on('submit', function (event) {
        event.preventDefault();
        const isHard = this.id === 'ProsesHapusPermanen';
        const $modal = isHard ? $('#ModalHapusPermanen') : $('#ModalHapus');
        kirimForm({
            url: 'ProsesHapus.php',
            data: new FormData(this),
            button: isHard ? $('#ButtonHapusPermanen') : $('#ButtonHapus'),
            notifikasi: isHard ? $('#NotifikasiHapusPermanen') : $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $modal.modal('hide');
                tampilkanToastSukses(response.message, response.warning === true);
                TabelMedication();
            }
        });
    });

    // ==============================
    // MULTI SATUAN
    // ==============================
    let multiSatuanMedicationId = 0;

    function muatMultiSatuan() {
        muatFragmen($('#FormMultiSatuan'), 'FormMultiSatuan.php', { medicationId: multiSatuanMedicationId }, 'Gagal memuat daftar satuan.');
    }

    // Satuan tidak harus terdaftar pada referensi (mis. Strip, Dus, Box), sehingga dapat diketik manual
    initSelect2Ajax($('#multi_form_name'), {
        url: BASE_URL + 'Select2Referensi.php?type=sediaan',
        placeholder: 'Pilih atau ketik satuan/sediaan...',
        tags: true
    });
    $('#multi_form_name').on('select2:select', function (event) {
        const data = event.params.data || {};
        $('#multi_form_code').val(data.code || '');
        $('#multi_form_display').val(data.display || '');
        $('#multi_form_system').val(data.system || '');
    }).on('select2:clear', function () {
        $('#multi_form_code, #multi_form_display, #multi_form_system').val('');
    });

    $(document).on('click', '.modal_multi_satuan', function (event) {
        event.preventDefault();
        multiSatuanMedicationId = $(this).data('id');
        $('#ModalMultiSatuan').modal('show');
        muatMultiSatuan();
    });

    // Buka form tambah atau edit multi satuan
    $(document).on('click', '.multi-form-add, .multi-form-edit', function () {
        const button = $(this);
        const isEdit = button.hasClass('multi-form-edit');
        const $select = $('#multi_form_name');

        $('#ProsesMultiSatuan')[0].reset();
        $('#NotifikasiMultiSatuan').empty();
        $('#multi_form_action').val(isEdit ? 'update' : 'create');
        $('#multi_form_medication_id').val(button.data('medication-id'));
        $('#multi_form_id').val(isEdit ? button.data('id') : '');
        $('#ModalFormMultiSatuanLabel').html(isEdit
            ? '<i class="bi bi-pencil"></i> Edit Multi Satuan'
            : '<i class="bi bi-plus"></i> Tambah Multi Satuan');

        $select.empty();
        if (isEdit) {
            $select.append(new Option(String(button.data('name')), String(button.data('name')), true, true));
            $('#multi_form_code').val(button.data('code') || '');
            $('#multi_form_display').val(button.data('display') || '');
            $('#multi_form_system').val(button.data('system') || '');
            $('#multi_form_factor').val(button.data('factor'));
        }
        // Simpan faktor awal untuk mengetahui apakah satuan default ikut berubah
        $('#ProsesMultiSatuan').data('original-factor', isEdit ? parseFloat(button.attr('data-factor')) : null);
        $select.trigger('change');
        $('#ModalFormMultiSatuan').modal('show');
    });

    // Satuan default (faktor konversi 1) tampil pada tabel utama, sehingga tabel dimuat ulang bila ikut berubah.
    function isSatuanDefault(factor) {
        return factor === 1;
    }

    $('#ProsesMultiSatuan').on('submit', function (event) {
        event.preventDefault();
        const ubahDefault = isSatuanDefault(parseFloat($('#multi_form_factor').val()))
            || isSatuanDefault($(this).data('original-factor'));
        kirimForm({
            url: 'ProsesMultiSatuan.php',
            data: new FormData(this),
            button: $('#ButtonMultiSatuan'),
            notifikasi: $('#NotifikasiMultiSatuan'),
            onSuccess: function (response) {
                $('#ModalFormMultiSatuan').modal('hide');
                tampilkanToastSukses(response.message);
                muatMultiSatuan();
                if (ubahDefault) {
                    TabelMedication();
                }
            }
        });
    });

    // Konfirmasi hapus multi satuan
    $(document).on('click', '.multi-form-delete', function () {
        const button = $(this);
        $('#NotifikasiHapusMultiSatuan').empty();
        $('#delete_multi_form_medication_id').val(button.data('medication-id'));
        $('#delete_multi_form_id').val(button.data('id'));
        $('#ProsesHapusMultiSatuan').data('original-factor', parseFloat(button.attr('data-factor')));
        $('#delete_multi_form_preview').empty().append(
            $('<div>').append($('<span class="text-muted">').text('Satuan: '), $('<b>').text(button.data('name'))),
            $('<div>').append($('<span class="text-muted">').text('Faktor Konversi: '), $('<b>').text(button.data('factor')))
        );
        $('#ModalHapusMultiSatuan').modal('show');
    });

    $('#ProsesHapusMultiSatuan').on('submit', function (event) {
        event.preventDefault();
        const ubahDefault = isSatuanDefault($(this).data('original-factor'));
        kirimForm({
            url: 'ProsesMultiSatuan.php',
            data: new FormData(this),
            button: $('#ButtonHapusMultiSatuan'),
            notifikasi: $('#NotifikasiHapusMultiSatuan'),
            onSuccess: function (response) {
                $('#ModalHapusMultiSatuan').modal('hide');
                tampilkanToastSukses(response.message);
                muatMultiSatuan();
                if (ubahDefault) {
                    TabelMedication();
                }
            }
        });
    });

    // ==============================
    // HARGA JUAL
    // ==============================
    let hargaJualMedicationId = 0;

    function muatHargaJual() {
        muatFragmen($('#FormHargaJual'), 'FormHargaJual.php', { medicationId: hargaJualMedicationId }, 'Gagal memuat daftar harga jual.');
    }

    $(document).on('click', '.modal_harga_jual', function (event) {
        event.preventDefault();
        hargaJualMedicationId = $(this).data('id');
        $('#ModalHargaJual').modal('show');
        muatHargaJual();
    });

    // Buka form tambah atau edit harga jual
    $(document).on('click', '.price-add, .price-edit', function () {
        const button = $(this);
        const isEdit = button.hasClass('price-edit');

        $('#ProsesHargaJual')[0].reset();
        $('#NotifikasiHargaJual').empty();
        $('#price_action').val(isEdit ? 'update' : 'create');
        $('#price_medication_id').val(button.data('medication-id'));
        $('#price_id').val(isEdit ? button.data('id') : '');
        $('#ModalFormHargaJualLabel').html(isEdit
            ? '<i class="bi bi-pencil"></i> Edit Harga Jual'
            : '<i class="bi bi-plus"></i> Tambah Harga Jual');
        if (isEdit) {
            $('#price_name').val(button.data('name'));
            $('#price_description').val(button.data('description') || '');
            $('#price_value').val(button.attr('data-price') || '');
        }
        $('#ModalFormHargaJual').modal('show');
    });
    $('#ModalFormHargaJual').on('shown.bs.modal', function (event) {
        if (event.target === this) {
            $('#price_name').trigger('focus');
        }
    });

    $('#ProsesHargaJual').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHargaJual.php',
            data: new FormData(this),
            button: $('#ButtonHargaJual'),
            notifikasi: $('#NotifikasiHargaJual'),
            onSuccess: function (response) {
                $('#ModalFormHargaJual').modal('hide');
                tampilkanToastSukses(response.message);
                muatHargaJual();
                TabelMedication();
            }
        });
    });

    // Detail harga jual
    $(document).on('click', '.price-detail', function () {
        $('#ModalDetailHargaJual').modal('show');
        muatFragmen($('#FormDetailHargaJual'), 'FormDetailHargaJual.php', {
            medicationId: $(this).data('medication-id'),
            medicationSellingPriceId: $(this).data('id')
        }, 'Gagal memuat detail harga jual.');
    });

    // Konfirmasi hapus harga jual
    $(document).on('click', '.price-delete', function () {
        const button = $(this);
        $('#NotifikasiHapusHargaJual').empty();
        $('#delete_price_medication_id').val(button.data('medication-id'));
        $('#delete_price_id').val(button.data('id'));
        $('#delete_price_preview').empty().append(
            $('<div>').append($('<span class="text-muted">').text('Kategori: '), $('<b>').text(button.data('name'))),
            $('<div>').append($('<span class="text-muted">').text('Harga: '), $('<b>').text(button.data('price-label')))
        );
        $('#ModalHapusHargaJual').modal('show');
    });

    $('#ProsesHapusHargaJual').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHargaJual.php',
            data: new FormData(this),
            button: $('#ButtonHapusHargaJual'),
            notifikasi: $('#NotifikasiHapusHargaJual'),
            onSuccess: function (response) {
                $('#ModalHapusHargaJual').modal('hide');
                tampilkanToastSukses(response.message);
                muatHargaJual();
                TabelMedication();
            }
        });
    });

    // ==============================
    // EXPORT
    // ==============================
    $('#ModalDownload').on('show.bs.modal', function () {
        const totalTarget = $('#total_data_export');
        totalTarget.text('...');
        $.ajax({
            url: BASE_URL + 'CountExport.php',
            type: 'GET',
            dataType: 'json',
            cache: false,
            success: function (response) {
                totalTarget.text(response && response.status === 'success' ? (response.formatted || '0') : '-');
            },
            error: function () {
                totalTarget.text('-');
            }
        });
    });

    // ==============================
    // IMPORT
    // ==============================
    $('#ModalUpload').on('hidden.bs.modal', function () {
        $('#NotifikasiUpload').empty();
        $('#ProsesUpload')[0].reset();
        $('#dropzoneTextMedication').text(DROPZONE_TEXT);
    });

    $('#ProsesUpload').on('submit', function (event) {
        event.preventDefault();
        const notifikasi = $('#NotifikasiUpload');
        kirimForm({
            url: 'ProsesUpload.php',
            data: new FormData(this),
            button: $('#ButtonUpload'),
            notifikasi: notifikasi,
            onSuccess: function (response) {
                const summary = response.summary || { success: 0, failed: 0 };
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
                    resultTable.find('tbody').append(
                        $('<tr>').append(
                            $('<td>').text(result.row),
                            $('<td>').addClass(isSuccess ? 'text-success fw-semibold' : 'text-danger fw-semibold').text(isSuccess ? 'Berhasil' : 'Gagal'),
                            $('<td>').text(result.message || '-')
                        )
                    );
                });

                notifikasi.append($('<div>').addClass('alert mb-2 ' + (summary.failed > 0 ? 'alert-warning' : 'alert-success')).text(response.message || 'Import selesai.'));
                if (response.results && response.results.length) {
                    notifikasi.append(resultTable);
                }
                $('#ProsesUpload')[0].reset();
                $('#dropzoneTextMedication').text(DROPZONE_TEXT);
                if (summary.success > 0) {
                    tampilkanToastSukses(response.message);
                    TabelMedication();
                }
            }
        });
    });

    // ---------- Dropzone file import ----------
    (function () {
        const dropzone = document.getElementById('dropzoneMedication');
        const fileInput = document.getElementById('file_medication');
        const dropzoneText = document.getElementById('dropzoneTextMedication');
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
        dropzone.addEventListener('dragleave', function () {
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
            dropzoneText.textContent = fileInput.files.length ? fileInput.files[0].name : DROPZONE_TEXT;
        });
    })();
});

$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/ClinicalImpressionResume/';
    const PATIENT_URL = '_Page/Pasien/';
    const ENCOUNTER_URL = '_Page/Kunjungan/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data clinical impression berhasil diperbarui.');
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: 2500 }).show();
    }

    // Tampilkan alert aman (teks), opsional dengan daftar kekurangan dan respons SATUSEHAT lengkap.
    function tampilkanAlert(container, pesan, kelas, daftar, respons, kodeHttp) {
        const $alert = $('<div>').addClass('alert mb-0 ' + (kelas || 'alert-danger')).append($('<small>').text(pesan || 'Terjadi kesalahan pada server.'));
        if (Array.isArray(daftar) && daftar.length) {
            const $list = $('<ul>').addClass('mb-0 mt-1 small');
            daftar.forEach(function (item) {
                $list.append($('<li>').text(item));
            });
            $alert.append($list);
        }
        if (typeof respons === 'string' && respons !== '') {
            $alert.append(
                $('<small>').addClass('d-block mt-2 fw-semibold').text('Respons SATUSEHAT' + (kodeHttp ? ' (HTTP ' + kodeHttp + ')' : '') + ':'),
                $('<pre>').addClass('bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre').text(respons)
            );
        }
        container.empty().append($alert);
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
                    options.onSuccess(response);
                } else {
                    tampilkanAlert(options.notifikasi, response.message, 'alert-danger', response.missing, response.response, response.http_code);
                }
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                tampilkanAlert(options.notifikasi, json.message || 'Terjadi kesalahan pada server.', 'alert-danger', json.missing, json.response, json.http_code);
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    }

    // Data tersimpan tetapi belum terkirim ke SATUSEHAT: tampilkan pesan dan respons lengkap pada modal tersendiri.
    function tampilkanHasilKirim(response) {
        if (response.warning === true) {
            tampilkanAlert($('#FormResponSatuSehat'), response.message, 'alert-warning', response.missing, response.response, response.http_code);
            $('#ModalResponSatuSehat').modal('show');
        } else {
            tampilkanToastSukses(response.message);
        }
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
            error: function (xhr) {
                if (xhr && typeof xhr.responseText === 'string' && xhr.responseText.indexOf('alert') !== -1) {
                    container.html(xhr.responseText);
                } else {
                    container.empty().append($('<div>').addClass('alert alert-danger mb-0').append($('<small>').text(pesanGagal)));
                }
            }
        });
    }

    // Muat ulang tabel clinical impression beserta metadata paginasi.
    function TabelClinicalImpressionResume() {
        const target = $('#tabel_clinical_impression_resume');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelClinicalImpressionResume.php',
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
                target.html('<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data clinical impression.</td></tr>');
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
        const $parent = $select.parent().addClass('position-relative');

        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $parent,
            placeholder: options.placeholder,
            allowClear: true,
            language: {
                noResults: function () {
                    return options.noResults || 'Data tidak ditemukan';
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
                cache: false
            }
        });
    }

    // Alert informasi pasien / kunjungan / tenaga kesehatan di bawah isian terkait.
    // Permintaan lama diabaikan bila pilihan sudah berganti sebelum respons tiba.
    function muatInfo($form, type, id) {
        const $info = $form.find('.ci-resume-info[data-info="' + type + '"]');
        $info.attr('data-id', id || '');
        if (!id) {
            $info.empty();
            return;
        }
        $info.html('<div class="small text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Memuat informasi...</div>');
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'InfoClinicalImpressionResume.php',
            dataType: 'html',
            data: { type: type, id: id },
            success: function (html) {
                if (String($info.attr('data-id')) === String(id)) {
                    $info.html(html);
                }
            },
            error: function (xhr) {
                if (String($info.attr('data-id')) === String(id)) {
                    $info.html(xhr.responseText || '<div class="alert alert-danger small mb-0">Gagal memuat informasi.</div>');
                }
            }
        });
    }

    // Inisialisasi Select2, alert informasi, dan state awal checkbox SATUSEHAT pada form tambah/edit.
    function initClinicalImpressionForm($form) {
        initSelect2Ajax($form.find('.ci-resume-select-patient'), {
            url: BASE_URL + 'Select2ClinicalImpressionResume.php?type=pasien',
            placeholder: 'Cari nama, NIK, atau No.RM...'
        });
        initSelect2Ajax($form.find('.ci-resume-select-personel'), {
            url: BASE_URL + 'Select2ClinicalImpressionResume.php?type=nakes',
            placeholder: 'Cari nama atau NIK tenaga kesehatan...'
        });
        initSelect2Ajax($form.find('.ci-resume-select-reference'), {
            url: BASE_URL + 'Select2ClinicalImpressionResume.php?type=referensi',
            placeholder: 'Cari referensi clinical impression (opsional)...'
        });
        $form.find('.ci-resume-inv-row').each(function () {
            aturBarisInvestigasi($(this));
        });
        nomoriInvestigasi($form);
        const $code = $form.find('.ci-resume-satusehat-id');
        $form.find('.ci-resume-send-satusehat').prop('checked', false);
        $code.prop('readonly', false).val($code.attr('data-original') || '');
        // Form edit: pasien, kunjungan, dan tenaga kesehatan sudah terisi, informasinya langsung dimuat
        $form.find('.ci-resume-info').each(function () {
            const id = $(this).attr('data-id') || '';
            if (id !== '') {
                muatInfo($form, $(this).attr('data-info'), id);
            }
        });
    }

    // ---------- Investigasi ----------

    // Nomori ulang judul baris investigasi
    function nomoriInvestigasi($form) {
        $form.find('.ci-resume-inv-row').each(function (index) {
            $(this).find('.ci-resume-inv-number').text('Investigasi #' + (index + 1));
        });
    }

    // Tampilkan isian sesuai tipe resource; Select2 sumber dibatasi pasien + kunjungan pada daftar investigasi
    function aturBarisInvestigasi($row) {
        const type = $row.find('.ci-resume-inv-type').val() || '';
        const isManual = type === 'DiagnosticReport';
        $row.find('.ci-resume-inv-source').toggleClass('d-none', type === '' || isManual);
        $row.find('.ci-resume-inv-manual-wrap').toggleClass('d-none', !isManual);
        if (type === '' || isManual) {
            return;
        }
        const $list = $row.closest('.ci-resume-inv-list');
        initSelect2Ajax($row.find('.ci-resume-inv-select'), {
            url: function () {
                return BASE_URL + 'Select2ClinicalImpressionResume.php?type=investigasi'
                    + '&resource_type=' + encodeURIComponent(type)
                    + '&patientId=' + encodeURIComponent($list.attr('data-patient-id') || '')
                    + '&encounterId=' + encodeURIComponent($list.attr('data-encounter-id') || '');
            },
            placeholder: 'Cari data ' + type + ' pada kunjungan ini...',
            noResults: 'Tidak ada data ' + type + ' ber-ID SATUSEHAT pada kunjungan ini'
        });
    }

    // Form tambah: investigasi dikosongkan setiap pasien/kunjungan berganti, dan baru dapat ditambah setelah kunjungan dipilih
    function aturKunjunganInvestigasi($form, patientId, encounterId) {
        const $list = $form.find('.ci-resume-inv-list');
        $list.find('.ci-resume-inv-select.select2-hidden-accessible').select2('destroy');
        $list.empty().attr('data-patient-id', patientId).attr('data-encounter-id', encounterId);
        $form.find('.ci-resume-inv-add').prop('disabled', !(patientId && encounterId));
    }

    // Isi pilihan kunjungan sesuai pasien terpilih.
    function muatKunjungan($form, patientId) {
        const $encounter = $form.find('.ci-resume-select-encounter');
        $encounter.empty();
        muatInfo($form, 'kunjungan', '');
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
                const items = response.status === 'success' && Array.isArray(response.encounters) ? response.encounters : [];
                $encounter.empty().append(new Option(items.length ? 'Pilih Kunjungan' : 'Pasien belum memiliki kunjungan', '', true, true));
                items.forEach(function (item) {
                    $encounter.append(new Option(item.text, String(item.id), false, false));
                });
                $encounter.prop('disabled', !items.length);
            },
            error: function () {
                $encounter.empty().append(new Option('Gagal memuat kunjungan', '', true, true)).prop('disabled', true);
            }
        });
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
        if (!menu.length || menu.data('clinicalImpressionDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('clinical-impression-dropdown-menu');
        menu.before(placeholder);
        menu.data('clinicalImpressionDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('clinicalImpressionDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('clinicalImpressionDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('clinicalImpressionDropdownPlaceholder');
    });

    // ---------- Muat tabel awal ----------
    TabelClinicalImpressionResume();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelClinicalImpressionResume();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelClinicalImpressionResume();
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
        TabelClinicalImpressionResume();
    });

    // ==============================
    // INTERAKSI FORM (TAMBAH & EDIT)
    // ==============================

    // Pilih pasien: tampilkan informasi pasien dan isi daftar kunjungannya
    $(document).on('change', '.ci-resume-form .ci-resume-select-patient', function () {
        const $form = $(this).closest('.ci-resume-form');
        muatInfo($form, 'pasien', $(this).val() || '');
        muatKunjungan($form, $(this).val() || '');
        aturKunjunganInvestigasi($form, '', '');
    });

    // Pilih kunjungan: tampilkan informasi kunjungan; investigasi dikosongkan karena terikat pasien + kunjungan
    $(document).on('change', '.ci-resume-form .ci-resume-select-encounter', function () {
        const $form = $(this).closest('.ci-resume-form');
        muatInfo($form, 'kunjungan', $(this).val() || '');
        aturKunjunganInvestigasi($form, $form.find('.ci-resume-select-patient').val() || '', $(this).val() || '');
    });

    // Pilih tenaga kesehatan: tampilkan informasi tenaga kesehatan
    $(document).on('change', '.ci-resume-form .ci-resume-select-personel', function () {
        muatInfo($(this).closest('.ci-resume-form'), 'nakes', $(this).val() || '');
    });

    // Pilih referensi: isi Nama, Code, Display, dan System (tetap dapat diubah)
    $(document).on('select2:select', '.ci-resume-form .ci-resume-select-reference', function (event) {
        const data = event.params && event.params.data ? event.params.data : {};
        const $form = $(this).closest('.ci-resume-form');
        $form.find('.ci-resume-category-name').val(data.name || '');
        $form.find('.ci-resume-category-display').val(data.display || '');
        $form.find('.ci-resume-category-code').val(data.code || '');
        $form.find('.ci-resume-category-system').val(data.system || '');
    });

    // Checkbox kirim SATUSEHAT: ID Clinical Impression dikosongkan dan readonly
    $(document).on('change', '.ci-resume-form .ci-resume-send-satusehat', function () {
        const $code = $(this).closest('.ci-resume-form').find('.ci-resume-satusehat-id');
        if ($(this).is(':checked')) {
            $code.val('').prop('readonly', true);
        } else {
            $code.prop('readonly', false).val($code.attr('data-original') || '');
        }
    });

    // ==============================
    // INVESTIGASI (BARIS DINAMIS)
    // ==============================

    // Tambah baris investigasi dari template
    $(document).on('click', '.ci-resume-form .ci-resume-inv-add', function () {
        const $form = $(this).closest('.ci-resume-form');
        const template = $form.find('.ci-resume-inv-template')[0];
        if (!template) {
            return;
        }
        $form.find('.ci-resume-inv-list').append($(template.content.cloneNode(true)));
        nomoriInvestigasi($form);
    });

    // Hapus baris investigasi
    $(document).on('click', '.ci-resume-form .ci-resume-inv-remove', function () {
        const $form = $(this).closest('.ci-resume-form');
        const $row = $(this).closest('.ci-resume-inv-row');
        const $select = $row.find('.ci-resume-inv-select');
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        $row.remove();
        nomoriInvestigasi($form);
    });

    // Ganti tipe resource: kosongkan pilihan lama, tampilkan Select2 sumber atau input manual (DiagnosticReport)
    $(document).on('change', '.ci-resume-form .ci-resume-inv-type', function () {
        const $row = $(this).closest('.ci-resume-inv-row');
        const $select = $row.find('.ci-resume-inv-select');
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        $select.empty();
        $row.find('.ci-resume-inv-resource').val('');
        $row.find('.ci-resume-inv-manual').val('');
        aturBarisInvestigasi($row);
    });

    // Pilih data sumber: simpan ID SATUSEHAT dan isi keterangan dari label (tetap dapat diubah)
    $(document).on('select2:select', '.ci-resume-form .ci-resume-inv-select', function (event) {
        const data = event.params && event.params.data ? event.params.data : {};
        const $row = $(this).closest('.ci-resume-inv-row');
        $row.find('.ci-resume-inv-resource').val(data.id || '');
        if (data.label) {
            $row.find('.ci-resume-inv-note').val(data.label);
        }
    });
    $(document).on('select2:clear', '.ci-resume-form .ci-resume-inv-select', function () {
        $(this).closest('.ci-resume-inv-row').find('.ci-resume-inv-resource').val('');
    });

    // Input manual ID DiagnosticReport
    $(document).on('input', '.ci-resume-form .ci-resume-inv-manual', function () {
        $(this).closest('.ci-resume-inv-row').find('.ci-resume-inv-resource').val($.trim($(this).val()));
    });

    // ==============================
    // TAMBAH CLINICAL IMPRESSION
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        $('#NotifikasiTambah').empty();
        $('#ButtonTambah').prop('disabled', true);
        muatFragmen($('#FormTambah'), 'FormTambahClinicalImpressionResume.php', {}, 'Gagal memuat form tambah clinical impression.', function () {
            if ($('#FormTambah [name="summary"]').length) {
                initClinicalImpressionForm($('#ProsesTambah'));
                $('#ButtonTambah').prop('disabled', false);
            }
        });
    });

    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesTambahClinicalImpressionResume.php',
            data: new FormData(this),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                $('#ModalTambah').modal('hide');
                tampilkanHasilKirim(response);
                $('#ProsesFilter')[0].reset();
                $('#page_filter').val('1');
                TabelClinicalImpressionResume();
            }
        });
    });

    // ==============================
    // DETAIL
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailClinicalImpressionResume.php', { id_clinical_impression: $(this).data('id') }, 'Gagal memuat detail clinical impression.');
    });

    // ---------- Detail resource ClinicalImpression SATUSEHAT (klik ID Clinical Impression) ----------
    $(document).on('click', '.modal_detail_satusehat', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'DetailSatuSehatClinicalImpressionResume.php', { id_clinical_impression: $(this).data('id') }, 'Gagal memuat detail Clinical Impression SATUSEHAT.');
    });

    // ---------- Detail pasien (klik No.RM, fragmen fitur Pasien) ----------
    $(document).on('click', '.modal_detail_pasien', function (event) {
        event.preventDefault();
        $('#ModalDetailPasien').modal('show');
        muatFragmen($('#FormDetailPasien'), PATIENT_URL + 'FormDetail.php', { patientId: $(this).attr('data-patient-id') }, 'Gagal memuat detail pasien.');
    });

    // ---------- Detail kunjungan (klik Tgl.Kunjungan, fragmen fitur Kunjungan) ----------
    $(document).on('click', '.modal_detail_kunjungan', function (event) {
        event.preventDefault();
        $('#ModalDetailKunjungan').modal('show');
        muatFragmen($('#FormDetailKunjungan'), ENCOUNTER_URL + 'FormDetail.php', { encounterId: $(this).attr('data-encounter-id') }, 'Gagal memuat detail kunjungan.');
    });

    // ==============================
    // EDIT CLINICAL IMPRESSION
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEditClinicalImpressionResume.php', { id_clinical_impression: $(this).data('id') }, 'Gagal memuat form edit clinical impression.', function () {
            if ($('#FormEdit [name="id_clinical_impression"]').length) {
                initClinicalImpressionForm($('#ProsesEdit'));
                $('#ButtonEdit').prop('disabled', false);
            }
        });
    });

    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesEditClinicalImpressionResume.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanHasilKirim(response);
                TabelClinicalImpressionResume();
            }
        });
    });

    // ==============================
    // KIRIM KE SATUSEHAT (klik badge Kirim pada kolom ID Clinical Impression)
    // ==============================
    $(document).on('click', '.modal_kirim', function (event) {
        event.preventDefault();
        $('#NotifikasiKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
        $('#ModalKirim').modal('show');
        muatFragmen($('#FormKirim'), 'FormKirimClinicalImpressionResume.php', { id_clinical_impression: $(this).data('id') }, 'Gagal memuat data pengiriman.', function () {
            // Tombol kirim hanya aktif bila server menyatakan data lengkap
            $('#ButtonKirim').prop('disabled', $('#FormKirim .ci-resume-send-state').attr('data-ready') !== '1');
        });
    });

    $('#ProsesKirim').on('submit', function (event) {
        event.preventDefault();
        if ($('#FormKirim .ci-resume-send-state').attr('data-ready') !== '1') {
            return;
        }
        kirimForm({
            url: 'ProsesKirimClinicalImpressionResume.php',
            data: new FormData(this),
            button: $('#ButtonKirim'),
            notifikasi: $('#NotifikasiKirim'),
            onSuccess: function (response) {
                $('#ModalKirim').modal('hide');
                tampilkanToastSukses(response.message);
                TabelClinicalImpressionResume();
            }
        });
    });

    $('#ModalKirim').on('hidden.bs.modal', function () {
        $('#FormKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
    });

    // ==============================
    // HAPUS CLINICAL IMPRESSION (PERMANEN)
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapusClinicalImpressionResume.php', { id_clinical_impression: $(this).data('id') }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="id_clinical_impression"]').length);
        });
    });

    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHapusClinicalImpressionResume.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelClinicalImpressionResume();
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

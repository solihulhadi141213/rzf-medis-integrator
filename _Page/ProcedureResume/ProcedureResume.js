$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/ProcedureResume/';
    const PATIENT_URL = '_Page/Pasien/';
    const ENCOUNTER_URL = '_Page/Kunjungan/';
    const REFERENCE_URL = '_Page/Procedure/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data tindakan berhasil diperbarui.');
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

    // Data tersimpan tetapi pengiriman SATUSEHAT gagal: tampilkan pesan dan respons lengkap pada modal tersendiri.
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

    // Muat ulang tabel tindakan beserta metadata paginasi.
    function TabelProcedureResume() {
        const target = $('#tabel_procedure_resume');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelProcedureResume.php',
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
                target.html('<tr><td colspan="11" class="text-center text-danger py-4">Gagal memuat data tindakan.</td></tr>');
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
        const $parent = $select.parent().addClass('position-relative procedure-resume-select2');

        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $parent,
            placeholder: options.placeholder,
            allowClear: true,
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
                    return typeof options.extra === 'function' ? $.extend(query, options.extra()) : query;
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

    // Select2 nakes (performer) pada satu elemen select.
    function initSelectNakes($select) {
        initSelect2Ajax($select, {
            url: BASE_URL + 'Select2ProcedureResume.php?type=nakes',
            placeholder: 'Cari nama atau NIK nakes...'
        });
    }

    // Tampilkan ringkasan referensi tindakan terpilih di bawah Select2.
    function muatInfoReferensi($form) {
        const $info = $form.find('.procedure-resume-reference-info');
        const referenceId = $form.find('.procedure-resume-select-reference').val();
        if (!referenceId) {
            $info.empty();
            return;
        }
        muatFragmen($info, 'InfoReferensi.php', { procedureReferenceId: referenceId }, 'Gagal memuat informasi referensi tindakan.');
    }

    // Inisialisasi Select2, info referensi, dan state awal checkbox SATUSEHAT pada form tambah/edit.
    function initProcedureForm($form) {
        initSelect2Ajax($form.find('.procedure-resume-select-patient'), {
            url: BASE_URL + 'Select2ProcedureResume.php?type=pasien',
            placeholder: 'Cari nama, NIK, atau No.RM...'
        });
        initSelect2Ajax($form.find('.procedure-resume-select-reference'), {
            url: BASE_URL + 'Select2ProcedureResume.php?type=referensi',
            placeholder: 'Cari nama tindakan, kategori, atau ICD9...'
        });
        initSelect2Ajax($form.find('.procedure-resume-select-reason'), {
            url: BASE_URL + 'Select2ProcedureResume.php?type=alasan',
            placeholder: 'Cari kode atau deskripsi ICD (opsional)...',
            extra: function () {
                return { version: $form.find('.procedure-resume-select-version').val() || '' };
            }
        });
        muatInfoReferensi($form);
        const $code = $form.find('.procedure-resume-procedure-id');
        $form.find('.procedure-resume-send-satusehat').prop('checked', false);
        $code.prop('readonly', false).val($code.attr('data-original') || '');
    }

    // Isi pilihan kunjungan sesuai pasien terpilih.
    function muatKunjungan($form, patientId) {
        const $encounter = $form.find('.procedure-resume-select-encounter');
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

    // Tambah satu baris performer dari template pada form tambah.
    function tambahBarisPerformer($form) {
        const template = $form.find('.procedure-resume-performer-template')[0];
        if (!template) {
            return;
        }
        const $row = $(template.content.cloneNode(true)).children().first();
        $form.find('.procedure-resume-performer-list').append($row);
        initSelectNakes($row.find('.procedure-resume-select-personel'));
    }

    // ---------- Modal Performer ----------
    let performerProcedureId = 0;

    // Muat ulang daftar performer pada modal Performer.
    function muatDaftarPerformer() {
        muatFragmen($('#ListPerformer'), 'ListPerformer.php', { procedureId: performerProcedureId }, 'Gagal memuat daftar performer.');
    }

    // Sembunyikan dan kosongkan area form performer.
    function tutupFormPerformer() {
        $('#PerformerAction').addClass('d-none').removeAttr('data-url');
        $('#FormPerformer').empty();
        $('#NotifikasiPerformer').empty();
        $('#ButtonPerformer').prop('disabled', true);
    }

    // Buka area form performer (tambah/edit/hapus) dan muat isinya.
    function bukaFormPerformer(fragmentUrl, processUrl, data, isDelete) {
        const $area = $('#PerformerAction');
        $area.removeClass('d-none').attr('data-url', processUrl);
        $('#NotifikasiPerformer').empty();
        $('#ButtonPerformer').prop('disabled', true)
            .html(isDelete ? '<i class="bi bi-check"></i> Ya, Hapus' : '<i class="bi bi-save"></i> Simpan');
        muatFragmen($('#FormPerformer'), fragmentUrl, data, 'Gagal memuat form performer.', function () {
            if ($('#FormPerformer [name="procedureId"]').length) {
                initSelectNakes($('#FormPerformer .procedure-resume-select-personel'));
                $('#ButtonPerformer').prop('disabled', false);
            }
            $area[0].scrollIntoView({ block: 'nearest' });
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
        if (!menu.length || menu.data('procedureResumeDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('procedure-resume-dropdown-menu');
        menu.before(placeholder);
        menu.data('procedureResumeDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('procedureResumeDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('procedureResumeDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('procedureResumeDropdownPlaceholder');
    });

    // ---------- Muat tabel awal ----------
    TabelProcedureResume();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelProcedureResume();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelProcedureResume();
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
        TabelProcedureResume();
    });

    // ==============================
    // INTERAKSI FORM (TAMBAH & EDIT)
    // ==============================

    // Pilih pasien: isi patientId dan daftar kunjungannya
    $(document).on('select2:select', '.procedure-resume-form .procedure-resume-select-patient', function (event) {
        const data = event.params.data || {};
        const $form = $(this).closest('.procedure-resume-form');
        $form.find('.procedure-resume-patient-id').val(data.patientId || '');
        muatKunjungan($form, data.patientId || '');
    });
    $(document).on('select2:clear', '.procedure-resume-form .procedure-resume-select-patient', function () {
        const $form = $(this).closest('.procedure-resume-form');
        $form.find('.procedure-resume-patient-id').val('');
        muatKunjungan($form, '');
    });

    // Pilih referensi tindakan: tampilkan detailnya dalam alert-success
    $(document).on('change', '.procedure-resume-form .procedure-resume-select-reference', function () {
        muatInfoReferensi($(this).closest('.procedure-resume-form'));
    });

    // Ganti versi kode alasan: kode alasan dikosongkan dan pencarian mengikuti versi baru
    $(document).on('change', '.procedure-resume-form .procedure-resume-select-version', function () {
        $(this).closest('.procedure-resume-form').find('.procedure-resume-select-reason').val(null).empty().trigger('change');
    });

    // Baris performer: tambah dan hapus
    $(document).on('click', '.procedure-resume-form .procedure-resume-add-performer', function () {
        tambahBarisPerformer($(this).closest('.procedure-resume-form'));
    });
    $(document).on('click', '.procedure-resume-form .procedure-resume-remove-performer', function () {
        const $row = $(this).closest('.procedure-resume-performer-row');
        const $select = $row.find('.procedure-resume-select-personel');
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        $row.remove();
    });

    // Nakes yang sama tidak boleh dipilih dua kali pada satu tindakan
    $(document).on('select2:select', '.procedure-resume-performer-list .procedure-resume-select-personel', function (event) {
        const $current = $(this);
        const value = String((event.params.data || {}).id || '');
        const $list = $current.closest('.procedure-resume-performer-list');
        const duplicate = $list.find('.procedure-resume-select-personel').not($current).filter(function () {
            return String($(this).val() || '') === value;
        }).length > 0;
        if (duplicate) {
            $current.val(null).trigger('change');
            const $form = $current.closest('.procedure-resume-form');
            const $notice = $form.is('#ProsesTambah') ? $('#NotifikasiTambah') : $form.find('[id^="Notifikasi"]').first();
            tampilkanAlert($notice, 'Nakes tersebut sudah dipilih pada baris performer lain.', 'alert-warning');
        }
    });

    // Checkbox kirim SATUSEHAT: ID Procedure dikosongkan dan readonly
    $(document).on('change', '.procedure-resume-form .procedure-resume-send-satusehat', function () {
        const $code = $(this).closest('.procedure-resume-form').find('.procedure-resume-procedure-id');
        if ($(this).is(':checked')) {
            $code.val('').prop('readonly', true);
        } else {
            $code.prop('readonly', false).val($code.attr('data-original') || '');
        }
    });

    // ==============================
    // TAMBAH TINDAKAN
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        $('#NotifikasiTambah').empty();
        $('#ButtonTambah').prop('disabled', true);
        muatFragmen($('#FormTambah'), 'FormTambahProcedureResume.php', {}, 'Gagal memuat form tambah tindakan.', function () {
            if ($('#FormTambah [name="procedureReferenceId"]').length) {
                initProcedureForm($('#ProsesTambah'));
                $('#ButtonTambah').prop('disabled', false);
            }
        });
    });

    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesTambahProcedureResume.php',
            data: new FormData(this),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                $('#ModalTambah').modal('hide');
                tampilkanHasilKirim(response);
                $('#ProsesFilter')[0].reset();
                $('#page_filter').val('1');
                TabelProcedureResume();
            }
        });
    });

    // ==============================
    // DETAIL
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailProcedureResume.php', { procedureId: $(this).data('id') }, 'Gagal memuat detail tindakan.');
    });

    // ---------- Detail resource Procedure SATUSEHAT (klik ID Procedure) ----------
    $(document).on('click', '.modal_detail_satusehat', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'DetailSatuSehatProcedureResume.php', { procedureId: $(this).data('id') }, 'Gagal memuat detail Procedure SATUSEHAT.');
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

    // ---------- Detail referensi tindakan (klik Tindakan, fragmen fitur Referensi Tindakan) ----------
    $(document).on('click', '.modal_detail_referensi', function (event) {
        event.preventDefault();
        $('#ModalDetailReferensi').modal('show');
        muatFragmen($('#FormDetailReferensi'), REFERENCE_URL + 'FormDetail.php', { procedureReferenceId: $(this).attr('data-reference-id') }, 'Gagal memuat detail referensi tindakan.');
    });

    // ---------- Detail ICD9 (klik ICD9) ----------
    $(document).on('click', '.modal_detail_icd', function (event) {
        event.preventDefault();
        $('#ModalDetailIcd').modal('show');
        muatFragmen($('#FormDetailIcd'), 'DetailIcd9ProcedureResume.php', { procedureId: $(this).data('id') }, 'Gagal memuat detail ICD9.');
    });

    // ==============================
    // EDIT TINDAKAN
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEditProcedureResume.php', { procedureId: $(this).data('id') }, 'Gagal memuat form edit tindakan.', function () {
            if ($('#FormEdit [name="procedureId"]').length) {
                initProcedureForm($('#ProsesEdit'));
                $('#ButtonEdit').prop('disabled', false);
            }
        });
    });

    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesEditProcedureResume.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanHasilKirim(response);
                TabelProcedureResume();
            }
        });
    });

    // ==============================
    // KIRIM KE SATUSEHAT (klik badge Kirim pada kolom ID Procedure)
    // ==============================
    $(document).on('click', '.modal_kirim', function (event) {
        event.preventDefault();
        $('#NotifikasiKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
        $('#ModalKirim').modal('show');
        muatFragmen($('#FormKirim'), 'FormKirimProcedureResume.php', { procedureId: $(this).data('id') }, 'Gagal memuat data pengiriman.', function () {
            // Tombol kirim hanya aktif bila server menyatakan data lengkap
            $('#ButtonKirim').prop('disabled', $('#FormKirim .procedure-resume-send-state').attr('data-ready') !== '1');
        });
    });

    $('#ProsesKirim').on('submit', function (event) {
        event.preventDefault();
        if ($('#FormKirim .procedure-resume-send-state').attr('data-ready') !== '1') {
            return;
        }
        kirimForm({
            url: 'ProsesKirimProcedureResume.php',
            data: new FormData(this),
            button: $('#ButtonKirim'),
            notifikasi: $('#NotifikasiKirim'),
            onSuccess: function (response) {
                $('#ModalKirim').modal('hide');
                tampilkanToastSukses(response.message);
                TabelProcedureResume();
            }
        });
    });

    $('#ModalKirim').on('hidden.bs.modal', function () {
        $('#FormKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
    });

    // ==============================
    // PERFORMER (nakes yang terlibat dalam tindakan)
    // ==============================
    $(document).on('click', '.modal_performer', function (event) {
        event.preventDefault();
        performerProcedureId = parseInt($(this).data('id'), 10) || 0;
        tutupFormPerformer();
        $('#ModalPerformer').modal('show');
        muatDaftarPerformer();
    });

    $(document).on('click', '#ModalPerformer .procedure-resume-performer-add', function () {
        bukaFormPerformer('FormPerformer.php', 'ProsesTambahPerformer.php', { procedureId: $(this).data('id') }, false);
    });
    $(document).on('click', '#ModalPerformer .procedure-resume-performer-edit', function () {
        bukaFormPerformer('FormPerformer.php', 'ProsesEditPerformer.php', {
            procedureId: $(this).data('id'),
            procedurePerformerId: $(this).data('performer-id')
        }, false);
    });
    $(document).on('click', '#ModalPerformer .procedure-resume-performer-delete', function () {
        bukaFormPerformer('FormHapusPerformer.php', 'ProsesHapusPerformer.php', {
            procedureId: $(this).data('id'),
            procedurePerformerId: $(this).data('performer-id')
        }, true);
    });
    $(document).on('click', '#ModalPerformer .procedure-resume-performer-cancel', function () {
        tutupFormPerformer();
    });

    $('#ProsesPerformer').on('submit', function (event) {
        event.preventDefault();
        const processUrl = $('#PerformerAction').attr('data-url');
        if (!processUrl) {
            return;
        }
        kirimForm({
            url: processUrl,
            data: new FormData(this),
            button: $('#ButtonPerformer'),
            notifikasi: $('#NotifikasiPerformer'),
            onSuccess: function (response) {
                tutupFormPerformer();
                tampilkanToastSukses(response.message);
                muatDaftarPerformer();
                TabelProcedureResume();
            }
        });
    });

    $('#ModalPerformer').on('hidden.bs.modal', function () {
        tutupFormPerformer();
        $('#ListPerformer').empty();
        performerProcedureId = 0;
    });

    // ==============================
    // HAPUS TINDAKAN (PERMANEN)
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapusProcedureResume.php', { procedureId: $(this).data('id') }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="procedureId"]').length);
        });
    });

    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHapusProcedureResume.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelProcedureResume();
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

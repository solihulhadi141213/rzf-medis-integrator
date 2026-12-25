$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/EncounterResume/';
    const ENCOUNTER_URL = '_Page/Kunjungan/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi menggunakan Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data berhasil diperbarui.');
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: 3000 }).show();
    }

    // Tampilkan pesan aman tanpa menyisipkan HTML mentah; daftar kekurangan ditampilkan sebagai list.
    function tampilkanAlert(container, pesan, kelas, daftar) {
        const $alert = $('<div>').addClass('alert mb-0 ' + (kelas || 'alert-danger')).append($('<small>').text(pesan || 'Terjadi kesalahan pada server.'));
        if (Array.isArray(daftar) && daftar.length) {
            const $list = $('<ul>').addClass('mb-0 mt-1 small');
            daftar.forEach(function (item) {
                $list.append($('<li>').text(item));
            });
            $alert.append($list);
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
                    tampilkanAlert(options.notifikasi, response.message, 'alert-danger', response.missing);
                }
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                // Daftar kekurangan ditampilkan per baris, sehingga pesan ringkas saja yang dipakai
                const pesan = Array.isArray(json.missing) && json.missing.length
                    ? 'Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:'
                    : (json.message || 'Terjadi kesalahan pada server.');
                tampilkanAlert(options.notifikasi, pesan, 'alert-danger', json.missing);
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    }

    // Muat fragmen HTML; url diawali '_Page/' berarti fragmen milik fitur lain.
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
                if (xhr && xhr.responseText && /alert/.test(xhr.responseText)) {
                    container.html(xhr.responseText); // fragmen fitur lain mengirim pesan HTML dengan kode 4xx
                } else {
                    tampilkanAlert(container, pesanGagal);
                }
            }
        });
    }

    // Muat ulang tabel beserta metadata paginasi.
    function TabelEncounterResume() {
        const target = $('#tabel_encounter_resume');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelEncounterResume.php',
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
                target.html('<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data kunjungan.</td></tr>');
            }
        });
    }

    // Select2 DPJP berbasis AJAX dengan infinite scroll (10 data per halaman).
    function initSelect2Dpjp($select) {
        if (!$select.length || typeof $.fn.select2 !== 'function') {
            return;
        }
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        // Dropdown ditempelkan ke form group pembungkus select agar posisinya tetap di bawah input.
        const $parent = $select.parent().addClass('position-relative encounter-resume-select2');
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $parent,
            placeholder: 'Pilih DPJP...',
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
                url: BASE_URL + 'Select2Dpjp.php',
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

    // Buka modal kirim/perbarui encounter.
    function bukaModalKirim(encounterId, mode) {
        const isUpdate = mode === 'update';
        $('#ModalKirimLabel').html(isUpdate
            ? '<i class="bi bi-arrow-repeat"></i> Perbarui Encounter di SATUSEHAT'
            : '<i class="bi bi-send"></i> Kirim Encounter ke SATUSEHAT');
        $('#ButtonKirim').html(isUpdate ? '<i class="bi bi-arrow-repeat"></i> Perbarui' : '<i class="bi bi-send"></i> Kirim').prop('disabled', true);
        $('#NotifikasiKirim').empty();
        $('#ModalKirim').modal('show');
        muatFragmen($('#FormKirim'), 'FormSendEncounterResume.php', { encounterId: encounterId, mode: mode }, 'Gagal memuat form kirim encounter.', function () {
            const $state = $('#FormKirim .er-send-state');
            if ($state.length) {
                initSelect2Dpjp($('#FormKirim .er-select-dpjp'));
                $('#ButtonKirim').prop('disabled', false);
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

    // ---------- Muat tabel awal ----------
    TabelEncounterResume();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelEncounterResume();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelEncounterResume();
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
        TabelEncounterResume();
    });

    // ==============================
    // DETAIL
    // ==============================
    $(document).on('click', '.er-patient-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailPasien').modal('show');
        muatFragmen($('#FormDetailPasien'), 'FormDetailPasien.php', { patientId: $(this).attr('data-patient-id') }, 'Gagal memuat detail pasien.');
    });
    $(document).on('click', '.er-encounter-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailKunjungan').modal('show');
        muatFragmen($('#FormDetailKunjungan'), ENCOUNTER_URL + 'FormDetail.php', { encounterId: $(this).attr('data-id') }, 'Gagal memuat detail kunjungan.');
    });
    $(document).on('click', '.er-satusehat-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'DetailEncounterResume.php', { encounterId: $(this).attr('data-id') }, 'Gagal memuat detail Encounter SATUSEHAT.');
    });

    // ==============================
    // KIRIM / PERBARUI ENCOUNTER
    // ==============================
    $(document).on('click', '.er-send', function (event) {
        event.preventDefault();
        const encounterId = $(this).attr('data-id');
        const mode = $(this).attr('data-mode') === 'update' ? 'update' : 'send';
        // Dari modal detail SATUSEHAT: tutup detail terlebih dahulu
        if ($(this).attr('data-from-detail') === '1' && $('#ModalDetailSatuSehat').hasClass('show')) {
            $('#ModalDetailSatuSehat').one('hidden.bs.modal', function () {
                bukaModalKirim(encounterId, mode);
            }).modal('hide');
        } else {
            bukaModalKirim(encounterId, mode);
        }
    });

    $('#ProsesKirim').on('submit', function (event) {
        event.preventDefault();
        const isUpdate = $('#FormKirim [name="mode"]').val() === 'update';
        kirimForm({
            url: isUpdate ? 'ProsesEditEncounterResume.php' : 'ProsesSendEncounterResume.php',
            data: new FormData(this),
            button: $('#ButtonKirim'),
            notifikasi: $('#NotifikasiKirim'),
            onSuccess: function (response) {
                $('#ModalKirim').modal('hide');
                tampilkanToastSukses(response.message);
            }
        });
    });

    // Perubahan DPJP, poliklinik, atau status dapat tersimpan walaupun pengiriman gagal: tabel selalu dimuat ulang
    $('#ModalKirim').on('hidden.bs.modal', function () {
        const $select = $('#FormKirim .er-select-dpjp');
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
        $('#FormKirim').empty();
        TabelEncounterResume();
    });

    // ==============================
    // UPDATE ID IHS PASIEN
    // ==============================
    $(document).on('click', '.er-patient-ihs', function (event) {
        event.preventDefault();
        $('#NotifikasiUpdatePasien').empty();
        $('#ButtonUpdatePasien').prop('disabled', true);
        $('#ModalUpdatePasien').modal('show');
        muatFragmen($('#FormUpdatePasien'), 'FormUpdatePasien.php', { patientId: $(this).attr('data-patient-id') }, 'Gagal memuat data pasien.', function () {
            $('#ButtonUpdatePasien').prop('disabled', !$('#FormUpdatePasien [name="patientId"]').length);
        });
    });

    // Cari ID IHS berdasarkan NIK yang tersimpan
    $(document).on('click', '.er-search-ihs', function () {
        const $button = $(this);
        const $form = $('#ProsesUpdatePasien');
        const $result = $form.find('.er-ihs-result');
        const buttonText = $button.html();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mencari...');
        $result.empty();
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesCariIhs.php',
            dataType: 'json',
            data: {
                patientId: $form.find('[name="patientId"]').val(),
                csrf_token: $form.find('[name="csrf_token"]').val()
            },
            success: function (response) {
                const candidates = Array.isArray(response.candidates) ? response.candidates : [];
                if (response.status !== 'success' || !candidates.length) {
                    tampilkanAlert($result, response.message || 'ID IHS tidak ditemukan.');
                    return;
                }
                if (candidates.length === 1) {
                    pilihIhs($form, candidates[0]);
                    return;
                }
                // Lebih dari satu pasien (misalnya bayi kembar): pengguna memilih
                const $list = $('<div>').addClass('list-group');
                candidates.forEach(function (candidate) {
                    $list.append(
                        $('<button>').attr('type', 'button').addClass('list-group-item list-group-item-action er-ihs-candidate')
                            .data('candidate', candidate)
                            .text(candidate.id + ' - ' + (candidate.name || '-') + ' (' + (candidate.birthDate || '-') + ')')
                    );
                });
                $result.empty().append($('<div>').addClass('small text-muted mb-1').text('Pilih salah satu pasien SATUSEHAT:'), $list);
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                tampilkanAlert($result, json.message || 'Gagal mencari data pasien di SATUSEHAT.');
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });
    $(document).on('click', '.er-ihs-candidate', function () {
        pilihIhs($('#ProsesUpdatePasien'), $(this).data('candidate') || {});
    });

    // Tempel ID IHS ke input dan tampilkan rinciannya pada alert-success.
    function pilihIhs($form, candidate) {
        $form.find('[name="satuSehatCode"]').val(candidate.id || '');
        const detail = 'ID IHS ditemukan: ' + (candidate.id || '-')
            + ' | Nama: ' + (candidate.name || '-')
            + ' | Gender: ' + (candidate.gender || '-')
            + ' | Tanggal Lahir: ' + (candidate.birthDate || '-');
        tampilkanAlert($form.find('.er-ihs-result'), detail, 'alert-success');
    }

    $('#ProsesUpdatePasien').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesUpdatePasien.php',
            data: new FormData(this),
            button: $('#ButtonUpdatePasien'),
            notifikasi: $('#NotifikasiUpdatePasien'),
            onSuccess: function (response) {
                $('#ModalUpdatePasien').modal('hide');
                tampilkanToastSukses(response.message);
                TabelEncounterResume();
            }
        });
    });
});

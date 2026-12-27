$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/EpisodeOfCareResume/';
    const PATIENT_URL = '_Page/Pasien/';
    const ENCOUNTER_URL = '_Page/Kunjungan/';
    const REFERENCE_URL = '_Page/EpisodeOfCare/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data episode of care berhasil diperbarui.');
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
            processData: !(options.data instanceof FormData),
            contentType: options.data instanceof FormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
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

    // Muat ulang tabel episode of care beserta metadata paginasi.
    function TabelEpisodeOfCareResume() {
        const target = $('#tabel_episode_of_care_resume');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelEpisodeOfCareResume.php',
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
                target.html('<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data episode of care.</td></tr>');
            }
        });
    }

    // ---------- Select2 ----------

    // Select2 berbasis AJAX dengan infinite scroll (10 data per halaman).
    // options.extra (opsional) mengembalikan parameter tambahan yang dibaca saat permintaan dikirim.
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
                    const query = { q: params.term || '', page: params.page || 1 };
                    return typeof options.extra === 'function' ? $.extend(query, options.extra()) : query;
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

    // Tanggal selesai hanya untuk status finished (wajib) dan cancelled (aturan SATUSEHAT); selain itu dikosongkan.
    function aturTanggalSelesai($form) {
        const status = $form.find('.eoc-resume-status').val();
        const finished = status === 'finished';
        const allowed = finished || status === 'cancelled';
        const $end = $form.find('.eoc-resume-end');
        if (!allowed) {
            $end.val('');
        }
        $end.prop('disabled', !allowed).prop('required', finished);
        $form.find('.eoc-resume-end-required').toggleClass('d-none', !finished);
    }

    // Inisialisasi Select2, tanggal selesai, dan state awal checkbox SATUSEHAT pada form tambah/edit.
    function initEocForm($form) {
        initSelect2Ajax($form.find('.eoc-resume-select-patient'), {
            url: BASE_URL + 'Select2EpisodeOfCareResume.php?type=pasien',
            placeholder: 'Cari nama, NIK, atau No.RM...'
        });
        initSelect2Ajax($form.find('.eoc-resume-select-diagnosis'), {
            url: BASE_URL + 'Select2EpisodeOfCareResume.php?type=diagnosis',
            placeholder: 'Pilih diagnosis kunjungan awal...',
            noResults: 'Kunjungan awal belum memiliki diagnosis',
            extra: function () {
                return { encounterId: $form.find('.eoc-resume-encounter-id').val() || '' };
            }
        });
        initSelect2Ajax($form.find('.eoc-resume-select-personel'), {
            url: BASE_URL + 'Select2EpisodeOfCareResume.php?type=nakes',
            placeholder: 'Cari nama atau NIK tenaga medis...'
        });
        initSelect2Ajax($form.find('.eoc-resume-select-reference'), {
            url: BASE_URL + 'Select2EpisodeOfCareResume.php?type=referensi',
            placeholder: 'Cari referensi episode of care...'
        });
        aturTanggalSelesai($form);
        const $code = $form.find('.eoc-resume-episode-id');
        $form.find('.eoc-resume-send-satusehat').prop('checked', false);
        $code.prop('readonly', false).val($code.attr('data-original') || '');
        // Form edit: pasien sudah tetap, riwayat langsung dimuat
        const editPatientId = $form.find('.eoc-resume-history').attr('data-patient-id') || '';
        if (editPatientId !== '') {
            muatRiwayat($form, editPatientId);
        }
    }

    // Riwayat EOC pasien dari SATUSEHAT (pencarian berdasarkan ID IHS) di bawah isian pasien.
    // Permintaan lama diabaikan bila pasien sudah berganti sebelum respons tiba.
    function muatRiwayat($form, patientId) {
        const $history = $form.find('.eoc-resume-history');
        $history.attr('data-patient-id', patientId || '');
        if (!patientId) {
            $history.empty();
            return;
        }
        $history.html('<div class="small text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Memuat riwayat episode of care dari SATUSEHAT...</div>');
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'RiwayatEpisodeOfCare.php',
            dataType: 'html',
            data: { patientId: patientId },
            success: function (html) {
                if (String($history.attr('data-patient-id')) === String(patientId)) {
                    $history.html(html);
                }
            },
            error: function (xhr) {
                if (String($history.attr('data-patient-id')) === String(patientId)) {
                    $history.html(xhr.responseText || '<div class="alert alert-warning small mb-0">Gagal memuat riwayat episode of care.</div>');
                }
            }
        });
    }

    // Isi pilihan kunjungan awal sesuai pasien terpilih (kunjungan yang sudah terikat EOC nonaktif).
    function muatKunjungan($form, patientId) {
        const $encounter = $form.find('.eoc-resume-select-encounter');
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
                $encounter.empty().append(new Option(items.length ? 'Pilih Kunjungan Awal' : 'Pasien belum memiliki kunjungan', '', true, true));
                items.forEach(function (item) {
                    const option = new Option(item.text, String(item.id), false, false);
                    option.disabled = !!item.disabled;
                    $(option).attr('data-date', item.date || '');
                    $encounter.append(option);
                });
                $encounter.prop('disabled', !items.length);
            },
            error: function () {
                $encounter.empty().append(new Option('Gagal memuat kunjungan', '', true, true)).prop('disabled', true);
            }
        });
    }

    // Muat ulang isi modal Kelola Kunjungan.
    function muatKelolaKunjungan(episodeOfCareId) {
        muatFragmen($('#FormKunjungan'), 'KelolaKunjungan.php', { episodeOfCareId: episodeOfCareId }, 'Gagal memuat daftar kunjungan.', function () {
            initSelect2Ajax($('#FormKunjungan .eoc-resume-select-link'), {
                url: BASE_URL + 'Select2EpisodeOfCareResume.php?type=kunjungan',
                placeholder: 'Cari kode kunjungan...',
                noResults: 'Tidak ada kunjungan yang dapat ditambahkan',
                extra: function () {
                    return { episodeOfCareId: episodeOfCareId };
                }
            });
        });
    }

    // Kirim aksi Kelola Kunjungan (tambah atau lepas) lalu muat ulang daftar dan tabel.
    function prosesKunjungan(url, encounterId, $button) {
        const $box = $('#FormKunjungan .eoc-resume-visits');
        const episodeOfCareId = $box.attr('data-id');
        kirimForm({
            url: url,
            data: { csrf_token: $box.attr('data-csrf'), episodeOfCareId: episodeOfCareId, encounterId: encounterId },
            button: $button,
            notifikasi: $box.find('.eoc-resume-visit-notice'),
            onSuccess: function (response) {
                tampilkanToastSukses(response.message);
                muatKelolaKunjungan(episodeOfCareId);
                TabelEpisodeOfCareResume();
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
        if (!menu.length || menu.data('eocDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('eoc-dropdown-menu');
        menu.before(placeholder);
        menu.data('eocDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('eocDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('eocDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('eocDropdownPlaceholder');
    });

    // ---------- Muat tabel awal ----------
    TabelEpisodeOfCareResume();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelEpisodeOfCareResume();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelEpisodeOfCareResume();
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
        TabelEpisodeOfCareResume();
    });

    // ==============================
    // INTERAKSI FORM (TAMBAH & EDIT)
    // ==============================

    // Pilih pasien: isi daftar kunjungannya, kosongkan diagnosis, dan muat riwayat EOC SATUSEHAT
    $(document).on('change', '.eoc-resume-form .eoc-resume-select-patient', function () {
        const $form = $(this).closest('.eoc-resume-form');
        $form.find('.eoc-resume-select-diagnosis').val(null).trigger('change');
        muatKunjungan($form, $(this).val() || '');
        muatRiwayat($form, $(this).val() || '');
    });

    // Pilih kunjungan awal: kosongkan diagnosis dan isi Tanggal Mulai dengan tanggal kunjungan
    $(document).on('change', '.eoc-resume-form .eoc-resume-select-encounter', function () {
        const $form = $(this).closest('.eoc-resume-form');
        $form.find('.eoc-resume-select-diagnosis').val(null).trigger('change');
        const date = $(this).find('option:selected').attr('data-date') || '';
        if (date !== '') {
            $form.find('.eoc-resume-start').val(date);
        }
    });

    // Status berubah: atur tanggal selesai (finished wajib, cancelled opsional, lainnya nonaktif)
    $(document).on('change', '.eoc-resume-form .eoc-resume-status', function () {
        aturTanggalSelesai($(this).closest('.eoc-resume-form'));
    });

    // Checkbox kirim SATUSEHAT: ID Episode Of Care dikosongkan dan readonly
    $(document).on('change', '.eoc-resume-form .eoc-resume-send-satusehat', function () {
        const $code = $(this).closest('.eoc-resume-form').find('.eoc-resume-episode-id');
        if ($(this).is(':checked')) {
            $code.val('').prop('readonly', true);
        } else {
            $code.prop('readonly', false).val($code.attr('data-original') || '');
        }
    });

    // ==============================
    // TAMBAH EPISODE OF CARE
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        $('#NotifikasiTambah').empty();
        $('#ButtonTambah').prop('disabled', true);
        muatFragmen($('#FormTambah'), 'FormTambahEpisodeOfCareResume.php', {}, 'Gagal memuat form tambah episode of care.', function () {
            if ($('#FormTambah [name="EpisodeOfCareReferenceId"]').length) {
                initEocForm($('#ProsesTambah'));
                $('#ButtonTambah').prop('disabled', false);
            }
        });
    });

    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesTambahEpisodeOfCareResume.php',
            data: new FormData(this),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                $('#ModalTambah').modal('hide');
                tampilkanHasilKirim(response);
                $('#ProsesFilter')[0].reset();
                $('#page_filter').val('1');
                TabelEpisodeOfCareResume();
            }
        });
    });

    // ==============================
    // DETAIL
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailEpisodeOfCareResume.php', { episodeOfCareId: $(this).data('id') }, 'Gagal memuat detail episode of care.');
    });

    // ---------- Detail resource EpisodeOfCare SATUSEHAT (klik ID EOC) ----------
    $(document).on('click', '.modal_detail_satusehat', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'DetailSatuSehatEpisodeOfCareResume.php', { episodeOfCareId: $(this).data('id') }, 'Gagal memuat detail Episode Of Care SATUSEHAT.');
    });

    // ---------- Detail pasien (klik No.RM, fragmen fitur Pasien) ----------
    $(document).on('click', '.modal_detail_pasien', function (event) {
        event.preventDefault();
        $('#ModalDetailPasien').modal('show');
        muatFragmen($('#FormDetailPasien'), PATIENT_URL + 'FormDetail.php', { patientId: $(this).attr('data-patient-id') }, 'Gagal memuat detail pasien.');
    });

    // ---------- Detail kunjungan (klik Tgl.Kunjungan atau Detail pada Kelola Kunjungan, fragmen fitur Kunjungan) ----------
    $(document).on('click', '.modal_detail_kunjungan', function (event) {
        event.preventDefault();
        $('#ModalDetailKunjungan').modal('show');
        muatFragmen($('#FormDetailKunjungan'), ENCOUNTER_URL + 'FormDetail.php', { encounterId: $(this).attr('data-encounter-id') }, 'Gagal memuat detail kunjungan.');
    });

    // ---------- Detail referensi (klik Episode Of Care, fragmen fitur Episode Perawatan) ----------
    $(document).on('click', '.modal_detail_referensi', function (event) {
        event.preventDefault();
        $('#ModalDetailReferensi').modal('show');
        muatFragmen($('#FormDetailReferensi'), REFERENCE_URL + 'FormDetail.php', { id_episode_of_care_reference: $(this).attr('data-reference-id') }, 'Gagal memuat detail referensi episode of care.');
    });

    // ==============================
    // EDIT EPISODE OF CARE
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEditEpisodeOfCareResume.php', { episodeOfCareId: $(this).data('id') }, 'Gagal memuat form edit episode of care.', function () {
            if ($('#FormEdit [name="episodeOfCareId"]').length) {
                initEocForm($('#ProsesEdit'));
                $('#ButtonEdit').prop('disabled', false);
            }
        });
    });

    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesEditEpisodeOfCareResume.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanHasilKirim(response);
                TabelEpisodeOfCareResume();
            }
        });
    });

    // ==============================
    // KELOLA KUNJUNGAN (opsi Encounter)
    // ==============================
    $(document).on('click', '.modal_kunjungan', function (event) {
        event.preventDefault();
        $('#ModalKunjungan').modal('show');
        muatKelolaKunjungan($(this).data('id'));
    });

    // Tambah kunjungan ke episode of care
    $(document).on('click', '#FormKunjungan .eoc-resume-link-submit', function () {
        const encounterId = $('#FormKunjungan .eoc-resume-select-link').val() || '';
        if (encounterId === '') {
            tampilkanAlert($('#FormKunjungan .eoc-resume-visit-notice'), 'Pilih kunjungan yang akan ditambahkan.', 'alert-danger');
            return;
        }
        prosesKunjungan('ProsesTambahKunjunganEoc.php', encounterId, $(this));
    });

    // Lepas kunjungan: tampilkan konfirmasi pada baris terkait
    $(document).on('click', '#FormKunjungan .eoc-resume-unlink', function () {
        const $item = $(this).closest('.list-group-item');
        $item.find('.eoc-resume-unlink-confirm').removeClass('d-none');
        $item.find('.eoc-resume-visit-actions').addClass('d-none');
    });
    $(document).on('click', '#FormKunjungan .eoc-resume-unlink-cancel', function () {
        const $item = $(this).closest('.list-group-item');
        $item.find('.eoc-resume-unlink-confirm').addClass('d-none');
        $item.find('.eoc-resume-visit-actions').removeClass('d-none');
    });
    $(document).on('click', '#FormKunjungan .eoc-resume-unlink-yes', function () {
        prosesKunjungan('ProsesLepasKunjunganEoc.php', $(this).attr('data-encounter-id'), $(this));
    });

    $('#ModalKunjungan').on('hidden.bs.modal', function (event) {
        if (event.target === this) {
            $('#FormKunjungan').empty();
        }
    });

    // ==============================
    // KIRIM KE SATUSEHAT (klik badge Kirim pada kolom ID EOC)
    // ==============================
    $(document).on('click', '.modal_kirim', function (event) {
        event.preventDefault();
        $('#NotifikasiKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
        $('#ModalKirim').modal('show');
        muatFragmen($('#FormKirim'), 'FormKirimEpisodeOfCareResume.php', { episodeOfCareId: $(this).data('id') }, 'Gagal memuat data pengiriman.', function () {
            // Tombol kirim hanya aktif bila server menyatakan data lengkap
            $('#ButtonKirim').prop('disabled', $('#FormKirim .eoc-resume-send-state').attr('data-ready') !== '1');
        });
    });

    $('#ProsesKirim').on('submit', function (event) {
        event.preventDefault();
        if ($('#FormKirim .eoc-resume-send-state').attr('data-ready') !== '1') {
            return;
        }
        kirimForm({
            url: 'ProsesKirimEpisodeOfCareResume.php',
            data: new FormData(this),
            button: $('#ButtonKirim'),
            notifikasi: $('#NotifikasiKirim'),
            onSuccess: function (response) {
                $('#ModalKirim').modal('hide');
                tampilkanToastSukses(response.message);
                TabelEpisodeOfCareResume();
            }
        });
    });

    $('#ModalKirim').on('hidden.bs.modal', function () {
        $('#FormKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
    });

    // ==============================
    // HAPUS EPISODE OF CARE (PERMANEN)
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapusEpisodeOfCareResume.php', { episodeOfCareId: $(this).data('id') }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="episodeOfCareId"]').length);
        });
    });

    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHapusEpisodeOfCareResume.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelEpisodeOfCareResume();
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

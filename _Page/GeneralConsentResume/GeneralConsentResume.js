$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/GeneralConsentResume/';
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
    // Bila tersedia, respons SATUSEHAT ditampilkan utuh di bawah pesan untuk penelusuran masalah.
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
                tampilkanAlert(options.notifikasi, json.message, 'alert-danger', json.missing, json.response, json.http_code);
            },
            complete: function () {
                button.prop('disabled', false).html(buttonText);
            }
        });
    }

    // Muat fragmen HTML; url diawali '_Page/' berarti fragmen milik fitur lain (Pasien, Kunjungan).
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
    function TabelGeneralConsent() {
        const target = $('#tabel_general_consent');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelGeneralConsentResume.php',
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
                target.html('<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data General Consent.</td></tr>');
            }
        });
    }

    // ---------- Pad tanda tangan (canvas + pointer events) ----------
    // Canvas diukur ulang ketika sudah terlihat (lebar modal tersembunyi = 0).
    function siapkanPadTandaTangan($container) {
        $container.find('.gc-signature-wrap').each(function () {
            const wrap = this;
            const canvas = wrap.querySelector('canvas.gc-signature-pad');
            if (!canvas || wrap.dataset.ready === '1' || canvas.clientWidth < 1) {
                return;
            }
            wrap.dataset.ready = '1';
            wrap.dataset.signed = '0';
            canvas.width = canvas.clientWidth;
            canvas.height = canvas.clientHeight;
            const context = canvas.getContext('2d');
            context.lineWidth = 2;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            context.strokeStyle = '#111827';
            let drawing = false;

            function titik(event) {
                const rect = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - rect.left) * (canvas.width / rect.width),
                    y: (event.clientY - rect.top) * (canvas.height / rect.height)
                };
            }
            canvas.addEventListener('pointerdown', function (event) {
                event.preventDefault();
                drawing = true;
                canvas.setPointerCapture(event.pointerId);
                const p = titik(event);
                context.beginPath();
                context.moveTo(p.x, p.y);
                context.lineTo(p.x + 0.1, p.y + 0.1);
                context.stroke();
                wrap.dataset.signed = '1';
            });
            canvas.addEventListener('pointermove', function (event) {
                if (!drawing) {
                    return;
                }
                event.preventDefault();
                const p = titik(event);
                context.lineTo(p.x, p.y);
                context.stroke();
            });
            ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (name) {
                canvas.addEventListener(name, function () {
                    drawing = false;
                });
            });
        });
    }

    // Salin gambar pad yang sudah digores ke input hidden sebagai data URL PNG.
    function simpanPadKeInput($container) {
        $container.find('.gc-signature-wrap').each(function () {
            const canvas = this.querySelector('canvas.gc-signature-pad');
            const input = this.querySelector('input[type="hidden"]');
            if (!canvas || !input) {
                return;
            }
            input.value = this.dataset.signed === '1' ? canvas.toDataURL('image/png') : '';
        });
    }

    // Tampilkan tombol hapus pada modal detail/lengkapi bila dokumen berhasil dimuat.
    function aturTombolHapus($button, id) {
        if (!$button.length) {
            return;
        }
        $button.attr('data-id', id || '').toggleClass('d-none', !id);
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
    TabelGeneralConsent();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelGeneralConsent();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelGeneralConsent();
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
        TabelGeneralConsent();
    });

    // ==============================
    // BUAT GENERAL CONSENT
    // ==============================
    $(document).on('click', '.gc-create', function (event) {
        event.preventDefault();
        $('#NotifikasiCreate').empty();
        $('#ButtonCreate').prop('disabled', true);
        $('#ModalTambah').modal('show');
        muatFragmen($('#FormCreate'), 'FormCreateGeneralConsentResume.php', { encounterId: $(this).attr('data-encounter-id') }, 'Gagal memuat form General Consent.', function () {
            $('#ButtonCreate').prop('disabled', !$('#FormCreate .gc-create-state').length);
        });
    });

    // Pihak pasien = Pasien: nama dan NIK terisi dari data pasien; selain itu dikosongkan bila masih berisi data pasien
    $(document).on('change', '#FormCreate .gc-signer-type', function () {
        const $state = $('#FormCreate .gc-create-state');
        const name = $state.attr('data-patient-name') || '';
        const nik = $state.attr('data-patient-nik') || '';
        const $name = $('#gc_penandatangan_nama');
        const $nik = $('#gc_penandatangan_nik');
        if ($(this).val() === 'Pasien') {
            $name.val(name);
            $nik.val(nik);
        } else {
            if ($name.val() === name) {
                $name.val('');
            }
            if ($nik.val() === nik) {
                $nik.val('');
            }
        }
    });

    // NIK hanya angka
    $(document).on('input', '#gc_petugas_nik, #gc_penandatangan_nik', function () {
        const clean = this.value.replace(/\D+/g, '').slice(0, 16);
        if (clean !== this.value) {
            this.value = clean;
        }
    });

    $('#ProsesCreate').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesCreatGeneralConsentResume.php',
            data: new FormData(this),
            button: $('#ButtonCreate'),
            notifikasi: $('#NotifikasiCreate'),
            onSuccess: function (response) {
                tampilkanToastSukses(response.message);
                TabelGeneralConsent();
                const newId = response.id;
                // Lanjut ke modal Lengkapi agar tanda tangan langsung dibubuhkan
                $('#ModalTambah').one('hidden.bs.modal', function () {
                    if (newId && $('#ModalLengkapi').length) {
                        bukaModalLengkapi(newId);
                    }
                }).modal('hide');
            }
        });
    });
    $('#ModalTambah').on('hidden.bs.modal', function () {
        $('#FormCreate').empty();
    });

    // ==============================
    // DETAIL
    // ==============================
    $(document).on('click', '.gc-detail', function (event) {
        event.preventDefault();
        const id = $(this).attr('data-id');
        $('#ButtonCetak').addClass('d-none').attr('href', '#');
        aturTombolHapus($('#ButtonHapusDetail'), '');
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailGeneralConsentResume.php', { id_general_consent: id }, 'Gagal memuat detail General Consent.', function () {
            const loaded = $('#FormDetail .gc-detail-state').length > 0;
            if (loaded) {
                $('#ButtonCetak').attr('href', BASE_URL + 'CetakGeneralConsentResume.php?id=' + encodeURIComponent(id)).removeClass('d-none');
            }
            aturTombolHapus($('#ButtonHapusDetail'), loaded ? id : '');
        });
    });

    // ==============================
    // LENGKAPI TANDA TANGAN
    // ==============================
    function bukaModalLengkapi(id) {
        $('#NotifikasiLengkapi').empty();
        $('#ButtonLengkapi').prop('disabled', true);
        aturTombolHapus($('#ButtonHapusLengkapi'), '');
        $('#ModalLengkapi').modal('show');
        muatFragmen($('#FormLengkapi'), 'FormUpdateGeneralConsentResume.php', { id_general_consent: id }, 'Gagal memuat form tanda tangan.', function () {
            const loaded = $('#FormLengkapi .gc-sign-state').length > 0;
            $('#ButtonLengkapi').prop('disabled', !loaded || !$('#FormLengkapi .gc-signature-wrap').length);
            aturTombolHapus($('#ButtonHapusLengkapi'), loaded ? id : '');
            siapkanPadTandaTangan($('#FormLengkapi'));
        });
    }
    $(document).on('click', '.gc-sign', function (event) {
        event.preventDefault();
        bukaModalLengkapi($(this).attr('data-id'));
    });
    $('#ModalLengkapi').on('shown.bs.modal', function () {
        siapkanPadTandaTangan($('#FormLengkapi'));
    });

    // Bersihkan pad tanda tangan
    $(document).on('click', '.gc-signature-clear', function () {
        const wrap = $(this).closest('.gc-signature-wrap')[0];
        const canvas = wrap ? wrap.querySelector('canvas.gc-signature-pad') : null;
        if (!canvas) {
            return;
        }
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        wrap.dataset.signed = '0';
        $(wrap).find('input[type="hidden"]').val('');
    });

    $('#ProsesLengkapi').on('submit', function (event) {
        event.preventDefault();
        simpanPadKeInput($('#FormLengkapi'));
        kirimForm({
            url: 'ProsesUpdateGeneralConsentResume.php',
            data: new FormData(this),
            button: $('#ButtonLengkapi'),
            notifikasi: $('#NotifikasiLengkapi'),
            onSuccess: function (response) {
                $('#ModalLengkapi').modal('hide');
                tampilkanToastSukses(response.message);
            }
        });
    });
    // Tanda tangan petugas dapat tersimpan lebih dulu: tabel dimuat ulang setiap modal ditutup
    $('#ModalLengkapi').on('hidden.bs.modal', function () {
        $('#FormLengkapi').empty();
        TabelGeneralConsent();
    });

    // ==============================
    // HAPUS (PERMANEN)
    // ==============================
    $(document).on('click', '.gc-delete', function (event) {
        event.preventDefault();
        const id = $(this).attr('data-id');
        if (!id) {
            return;
        }
        const $openModal = $(this).closest('.modal');
        const bukaHapus = function () {
            $('#NotifikasiHapus').empty();
            $('#ButtonHapus').prop('disabled', true);
            $('#ModalHapus').modal('show');
            muatFragmen($('#FormHapus'), 'FormDeleteGeneralConsentResume.php', { id_general_consent: id }, 'Gagal memuat data General Consent.', function () {
                $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="id_general_consent"]').length);
            });
        };
        if ($openModal.length && $openModal.hasClass('show')) {
            $openModal.one('hidden.bs.modal', bukaHapus).modal('hide');
        } else {
            bukaHapus();
        }
    });

    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesDeleteGeneralConsentResume.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelGeneralConsent();
            }
        });
    });

    // ==============================
    // DETAIL PASIEN, KUNJUNGAN, DAN CONSENT SATUSEHAT
    // ==============================
    $(document).on('click', '.gc-patient-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailPasien').modal('show');
        muatFragmen($('#FormDetailPasien'), '_Page/Pasien/FormDetail.php', { patientId: $(this).attr('data-patient-id') }, 'Gagal memuat detail pasien.');
    });
    $(document).on('click', '.gc-encounter-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailKunjungan').modal('show');
        muatFragmen($('#FormDetailKunjungan'), '_Page/Kunjungan/FormDetail.php', { encounterId: $(this).attr('data-encounter-id') }, 'Gagal memuat detail kunjungan.');
    });
    $(document).on('click', '.gc-satusehat-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'DetailSatuSehatGeneralConsentResume.php', { id_general_consent: $(this).attr('data-id') }, 'Gagal memuat detail Consent SATUSEHAT.');
    });

    // ==============================
    // KIRIM CONSENT KE SATUSEHAT
    // ==============================
    $(document).on('click', '.gc-send', function (event) {
        event.preventDefault();
        $('#NotifikasiKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
        $('#ModalKirim').modal('show');
        muatFragmen($('#FormKirim'), 'FormSendGeneralConsentResume.php', { id_general_consent: $(this).attr('data-id') }, 'Gagal memuat data pengiriman.', function () {
            // Tombol kirim hanya aktif bila server menyatakan data lengkap
            $('#ButtonKirim').prop('disabled', $('#FormKirim .gc-send-state').attr('data-ready') !== '1');
        });
    });

    $('#ProsesKirim').on('submit', function (event) {
        event.preventDefault();
        if ($('#FormKirim .gc-send-state').attr('data-ready') !== '1') {
            return;
        }
        kirimForm({
            url: 'ProsesSendGeneralConsentResume.php',
            data: new FormData(this),
            button: $('#ButtonKirim'),
            notifikasi: $('#NotifikasiKirim'),
            onSuccess: function (response) {
                $('#ModalKirim').modal('hide');
                tampilkanToastSukses(response.message);
                TabelGeneralConsent();
            }
        });
    });
    $('#ModalKirim').on('hidden.bs.modal', function () {
        $('#FormKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
    });

    // ==============================
    // EXPORT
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

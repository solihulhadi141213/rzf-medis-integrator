$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/ObservationResume/';
    const PATIENT_URL = '_Page/Pasien/';
    const ENCOUNTER_URL = '_Page/Kunjungan/';
    const REFERENCE_URL = '_Page/Observation/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';

    // Tampilkan notifikasi Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data hasil pemeriksaan berhasil diperbarui.');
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

    // Muat ulang tabel hasil pemeriksaan beserta metadata paginasi.
    function TabelObservationResume() {
        const target = $('#tabel_observation_resume');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelObservationResume.php',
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
                target.html('<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data hasil pemeriksaan.</td></tr>');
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
        const $parent = $select.parent().addClass('position-relative observation-resume-select2');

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

    // Inisialisasi Select2 dan state awal checkbox SATUSEHAT pada form tambah/edit.
    function initObservationResumeForm($form) {
        initSelect2Ajax($form.find('.observation-resume-select-patient'), {
            url: BASE_URL + 'Select2ObservationResume.php?type=pasien',
            placeholder: 'Cari nama, NIK, atau No.RM...'
        });
        initSelect2Ajax($form.find('.observation-resume-select-personel'), {
            url: BASE_URL + 'Select2ObservationResume.php?type=tenaga-medis',
            placeholder: 'Pilih tenaga medis...'
        });
        const $code = $form.find('.observation-resume-satusehat-code');
        $form.find('.observation-resume-send-satusehat').prop('checked', false);
        $code.prop('readonly', false).val($code.attr('data-original') || '');
    }

    // Isi select option dari respons JSON berisi daftar {id, text}.
    function isiOption($select, items, placeholder) {
        $select.empty().append(new Option(placeholder, '', true, true));
        items.forEach(function (item) {
            $select.append(new Option(item.text, String(item.id), false, false));
        });
    }

    // Isi pilihan kunjungan sesuai pasien terpilih.
    function muatKunjungan($form, patientId) {
        const $encounter = $form.find('.observation-resume-select-encounter');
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
                isiOption($encounter, items, items.length ? 'Pilih Kunjungan' : 'Pasien belum memiliki kunjungan');
                $encounter.prop('disabled', !items.length);
            },
            error: function () {
                $encounter.empty().append(new Option('Gagal memuat kunjungan', '', true, true)).prop('disabled', true);
            }
        });
    }

    // Isi pilihan jenis pemeriksaan sesuai kategori (dipakai form dan filter).
    function muatPemeriksaan($select, category, placeholder, onDone) {
        $select.empty();
        if (!category) {
            $select.append(new Option(placeholder.empty, '', true, true)).prop('disabled', true);
            return;
        }
        $select.append(new Option('Memuat pemeriksaan...', '', true, true)).prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ListPemeriksaan.php',
            dataType: 'json',
            data: { categoryName: category },
            success: function (response) {
                const items = response.status === 'success' && Array.isArray(response.references) ? response.references : [];
                isiOption($select, items, placeholder.ready);
                $select.prop('disabled', false);
                if (typeof onDone === 'function') {
                    onDone();
                }
            },
            error: function () {
                $select.empty().append(new Option('Gagal memuat pemeriksaan', '', true, true)).prop('disabled', true);
            }
        });
    }

    // Muat input hasil sesuai tipe hasil referensi terpilih.
    function muatFormHasil($form, referenceId) {
        const $result = $form.find('.observation-resume-result');
        muatFragmen($result, 'FormHasil.php', {
            observationReferenceId: referenceId || '',
            prefix: $result.attr('data-prefix') || 'add'
        }, 'Gagal memuat form hasil pemeriksaan.');
        $form.find('.observation-resume-result').nextAll('.alert-warning').remove();
    }

    // Susun ulang angka: titik ribuan otomatis, maksimal 13 digit bulat dan sejumlah digit desimal (sama dengan fitur Observation).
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
        if (!menu.length || menu.data('observationResumeDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('observation-resume-dropdown-menu');
        menu.before(placeholder);
        menu.data('observationResumeDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });
    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('observationResumeDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('observationResumeDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('observationResumeDropdownPlaceholder');
    });

    // ---------- Muat tabel awal ----------
    TabelObservationResume();

    // ---------- Paginasi ----------
    $(document).on('click', '#next_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(pageNow + 1);
        TabelObservationResume();
    });
    $(document).on('click', '#previous_page', function () {
        const pageNow = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, pageNow - 1));
        TabelObservationResume();
    });

    // ==============================
    // FILTER DATA
    // ==============================
    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').trigger('focus');
    });
    $('#filter_category').on('change', function () {
        muatPemeriksaan($('#filter_reference'), $(this).val(), { empty: 'Semua Pemeriksaan', ready: 'Semua Pemeriksaan' });
    });
    $('#ProsesFilter').on('submit', function (event) {
        event.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelObservationResume();
    });

    // ==============================
    // INTERAKSI FORM (TAMBAH & EDIT)
    // ==============================

    // Pilih pasien: isi patientId dan daftar kunjungannya
    $(document).on('select2:select', '.observation-resume-form .observation-resume-select-patient', function (event) {
        const data = event.params.data || {};
        const $form = $(this).closest('.observation-resume-form');
        $form.find('.observation-resume-patient-id').val(data.patientId || '');
        muatKunjungan($form, data.patientId || '');
    });
    $(document).on('select2:clear', '.observation-resume-form .observation-resume-select-patient', function () {
        const $form = $(this).closest('.observation-resume-form');
        $form.find('.observation-resume-patient-id').val('');
        muatKunjungan($form, '');
    });

    // Ganti kategori: daftar jenis pemeriksaan dimuat ulang dan input hasil dikosongkan
    $(document).on('change', '.observation-resume-form .observation-resume-select-category', function () {
        const $form = $(this).closest('.observation-resume-form');
        muatPemeriksaan($form.find('.observation-resume-select-reference'), $(this).val(), {
            empty: 'Pilih kategori terlebih dahulu',
            ready: 'Pilih Jenis Pemeriksaan'
        });
        muatFormHasil($form, '');
    });

    // Ganti jenis pemeriksaan: input hasil mengikuti tipe hasil referensi
    $(document).on('change', '.observation-resume-form .observation-resume-select-reference', function () {
        muatFormHasil($(this).closest('.observation-resume-form'), $(this).val());
    });

    // Checkbox kirim SATUSEHAT: ID Observation dikosongkan dan readonly
    $(document).on('change', '.observation-resume-form .observation-resume-send-satusehat', function () {
        const $code = $(this).closest('.observation-resume-form').find('.observation-resume-satusehat-code');
        if ($(this).is(':checked')) {
            $code.val('').prop('readonly', true);
        } else {
            $code.prop('readonly', false).val($code.attr('data-original') || '');
        }
    });

    // Input angka hasil: cegah karakter selain angka, titik, koma, dan minus
    $(document).on('beforeinput', '.observation-resume-number', function (event) {
        const data = event.originalEvent && event.originalEvent.data;
        if (data && /[^0-9.,-]/.test(data)) {
            event.preventDefault();
        }
    });

    // Format ulang setiap perubahan (termasuk tempel) dan jaga posisi kursor
    $(document).on('input', '.observation-resume-number', function () {
        const input = this;
        const lama = input.value;
        const kursor = input.selectionStart === null ? lama.length : input.selectionStart;
        const penandaKursor = lama.slice(0, kursor).replace(/[^0-9,-]/g, '').length;
        const maxDesimal = parseInt($(input).attr('data-decimals'), 10) || 0;
        const baru = formatInputAngka(lama, maxDesimal);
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
    // TAMBAH HASIL PEMERIKSAAN
    // ==============================
    $('#ModalTambah').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        $('#NotifikasiTambah').empty();
        $('#ButtonTambah').prop('disabled', true);
        // Form dimuat ulang agar waktu periksa default selalu waktu sekarang
        muatFragmen($('#FormTambah'), 'FormTambahObservationResume.php', {}, 'Gagal memuat form tambah hasil pemeriksaan.', function () {
            if ($('#FormTambah [name="observationDate"]').length) {
                initObservationResumeForm($('#ProsesTambah'));
                $('#ButtonTambah').prop('disabled', false);
            }
        });
    });

    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesTambahObservationResume.php',
            data: new FormData(this),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                $('#ModalTambah').modal('hide');
                tampilkanHasilKirim(response);
                $('#ProsesFilter')[0].reset();
                $('#filter_reference').empty().append(new Option('Semua Pemeriksaan', '', true, true)).prop('disabled', true);
                $('#page_filter').val('1');
                TabelObservationResume();
            }
        });
    });

    // ==============================
    // DETAIL
    // ==============================
    $(document).on('click', '.modal_detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailObservationResume.php', { observationResumeId: $(this).data('id') }, 'Gagal memuat detail hasil pemeriksaan.');
    });

    // ---------- Detail resource Observation SATUSEHAT (klik ID Observation) ----------
    $(document).on('click', '.modal_detail_satusehat', function (event) {
        event.preventDefault();
        $('#ModalDetailSatuSehat').modal('show');
        muatFragmen($('#FormDetailSatuSehat'), 'DetailSatuSehatObservationResume.php', { observationResumeId: $(this).data('id') }, 'Gagal memuat detail Observation SATUSEHAT.');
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

    // ---------- Detail referensi pemeriksaan (klik Pemeriksaan, fragmen fitur Observation) ----------
    $(document).on('click', '.modal_detail_referensi', function (event) {
        event.preventDefault();
        const $container = $('#FormDetailReferensi');
        $('#ModalDetailReferensi').modal('show');
        muatFragmen($container, REFERENCE_URL + 'FormDetail.php', { observationReferenceId: $(this).attr('data-reference-id') }, 'Gagal memuat detail referensi pemeriksaan.', function () {
            // Tombol ringkasan referensi turunan hanya berfungsi di halaman Observation: tampilkan sebagai teks
            $container.find('.modal_ref_usia, .modal_ref_coded, .modal_ref_range').each(function () {
                $(this).replaceWith($('<span>').text($(this).text().trim()));
            });
        });
    });

    // ==============================
    // EDIT HASIL PEMERIKSAAN
    // ==============================
    $(document).on('click', '.modal_edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ButtonEdit').prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEditObservationResume.php', { observationResumeId: $(this).data('id') }, 'Gagal memuat form edit hasil pemeriksaan.', function () {
            if ($('#FormEdit [name="observationResumeId"]').length) {
                initObservationResumeForm($('#ProsesEdit'));
                $('#ButtonEdit').prop('disabled', false);
            }
        });
    });

    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesEditObservationResume.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanHasilKirim(response);
                TabelObservationResume();
            }
        });
    });

    // ==============================
    // KIRIM KE SATUSEHAT (klik badge Kirim pada kolom ID Observation)
    // ==============================
    $(document).on('click', '.modal_kirim', function (event) {
        event.preventDefault();
        $('#NotifikasiKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
        $('#ModalKirim').modal('show');
        muatFragmen($('#FormKirim'), 'FormKirimObservationResume.php', { observationResumeId: $(this).data('id') }, 'Gagal memuat data pengiriman.', function () {
            // Tombol kirim hanya aktif bila server menyatakan data lengkap
            $('#ButtonKirim').prop('disabled', $('#FormKirim .observation-resume-send-state').attr('data-ready') !== '1');
        });
    });

    $('#ProsesKirim').on('submit', function (event) {
        event.preventDefault();
        if ($('#FormKirim .observation-resume-send-state').attr('data-ready') !== '1') {
            return;
        }
        kirimForm({
            url: 'ProsesKirimObservationResume.php',
            data: new FormData(this),
            button: $('#ButtonKirim'),
            notifikasi: $('#NotifikasiKirim'),
            onSuccess: function (response) {
                $('#ModalKirim').modal('hide');
                tampilkanToastSukses(response.message);
                TabelObservationResume();
            }
        });
    });

    $('#ModalKirim').on('hidden.bs.modal', function () {
        $('#FormKirim').empty();
        $('#ButtonKirim').prop('disabled', true);
    });

    // ==============================
    // HAPUS HASIL PEMERIKSAAN (PERMANEN)
    // ==============================
    $(document).on('click', '.modal_hapus', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ButtonHapus').prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapusObservationResume.php', { observationResumeId: $(this).data('id') }, 'Gagal memuat data penghapusan.', function () {
            $('#ButtonHapus').prop('disabled', !$('#FormHapus [name="observationResumeId"]').length);
        });
    });

    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        kirimForm({
            url: 'ProsesHapusObservationResume.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelObservationResume();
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

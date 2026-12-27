$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    const BASE_URL = '_Page/Kunjungan/';
    const PATIENT_URL = '_Page/Pasien/';
    const MAX_PHOTO_BYTES = 2 * 1024 * 1024;
    const PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    const LOADING_HTML = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
    const INPATIENT_LEVELS = ['class', 'room', 'bed'];
    const INPATIENT_PLACEHOLDERS = {
        class: 'Pilih kelas rawat',
        room: 'Pilih ruang rawat',
        bed: 'Pilih tempat tidur'
    };
    const REGION_LEVELS = ['province', 'city', 'district', 'village'];
    const REGION_PLACEHOLDERS = {
        province: 'Pilih provinsi',
        city: 'Pilih kabupaten/kota',
        district: 'Pilih kecamatan',
        village: 'Pilih desa/kelurahan'
    };

    // ---------- Notifikasi ----------
    function tampilkanToast(pesan, isWarning) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).toggleClass('text-bg-success', !isWarning).toggleClass('text-bg-warning', !!isWarning);
        $('#toastMessage').text(pesan || 'Proses berhasil.');
        // Peringatan ditampilkan lebih lama agar sempat dibaca
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: isWarning ? 8000 : 2500 }).show();
    }

    function tampilkanAlert(container, pesan, alertClass) {
        container.empty().append(
            $('<div>').addClass('alert ' + (alertClass || 'alert-danger') + ' mb-2').text(pesan || 'Terjadi kesalahan pada server.')
        );
    }

    function pesanErrorRequest(xhr, pesanDefault) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        return xhr && xhr.status === 0 ? 'Tidak dapat menghubungi server.' : pesanDefault;
    }

    // Respons HTML error (Form*.php) ditampilkan sebagai teks, bukan HTML
    function tampilkanErrorHtml(container, xhr, pesanDefault) {
        const text = xhr && xhr.responseText ? $('<div>').html(xhr.responseText).text().trim() : '';
        tampilkanAlert(container, text || pesanErrorRequest(xhr, pesanDefault));
    }

    function notifikasiForm($form) {
        const map = {
            ProsesEdit: '#NotifikasiEdit',
            ProsesTambahPasien: '#NotifikasiTambahPasien'
        };
        return $(map[$form.attr('id')] || '#NotifikasiTambah');
    }

    // ---------- Tabel dan paging ----------
    function TabelKunjungan() {
        const target = $('#tabel_kunjungan');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelKunjungan.php',
            data: $('#ProsesFilter').serialize(),
            success: function (data) {
                const rows = $('<tbody>').html(data).children('tr');
                const firstRow = rows.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                pageCount = Number.isNaN(pageCount) ? 0 : pageCount;
                currentPage = Number.isNaN(currentPage) ? 0 : currentPage;

                target.css('opacity', '0');
                setTimeout(function () {
                    target.empty().append(rows).css('opacity', '1');
                    $('#kunjungan_page_info').text(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) {
                        $('#page_filter').val(currentPage);
                    }
                    $('#kunjungan_previous_page').prop('disabled', currentPage <= 1);
                    $('#kunjungan_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 100);
            },
            error: function (xhr) {
                target.removeClass('blur-loading').css('opacity', '1').empty().append(
                    $('<tr>').append(
                        $('<td>').attr('colspan', 10).addClass('text-center text-danger py-4')
                            .text(pesanErrorRequest(xhr, 'Gagal memuat data kunjungan.'))
                    )
                );
            }
        });
    }

    // ---------- Section Data Kunjungan / Detail Kunjungan ----------
    function sectionDetailAktif() {
        return !$('#ViewDetailKunjungan').hasClass('d-none');
    }

    // pertahankanPosisi: muat ulang setelah tambah/edit/hapus tanpa mengosongkan isi,
    // sehingga tinggi halaman tidak menyusut dan posisi scroll tetap.
    function muatDetailSection(pertahankanPosisi) {
        const encounterId = $('#ViewDetailKunjungan').attr('data-encounter-id');
        const $target = $('#DetailKunjunganContent');
        const scrollTop = window.scrollY;
        if (pertahankanPosisi) {
            $target.addClass('blur-loading');
        } else {
            $target.html($('<div>').addClass('text-muted').text('Memuat detail kunjungan...'));
        }
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'DetailKunjungan.php',
            data: { encounterId: encounterId },
            success: function (html) {
                $target.html(html);
                if (pertahankanPosisi) {
                    window.scrollTo({ top: scrollTop, behavior: 'instant' });
                }
            },
            error: function (xhr) {
                tampilkanErrorHtml($target, xhr, 'Gagal memuat detail kunjungan.');
            },
            complete: function () {
                $target.removeClass('blur-loading');
            }
        });
    }

    function tampilkanSectionDetail(encounterId) {
        $('#ViewDetailKunjungan').attr('data-encounter-id', encounterId);
        $('#DetailButtonEdit, #DetailButtonHapus').attr('data-id', encounterId).data('id', encounterId);
        $('#ViewKunjungan').addClass('d-none');
        $('#ViewDetailKunjungan').removeClass('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
        muatDetailSection();
    }

    function tampilkanSectionData() {
        $('#ViewDetailKunjungan').addClass('d-none').attr('data-encounter-id', '');
        $('#DetailKunjunganContent').html($('<div>').addClass('text-muted').text('Pilih data kunjungan untuk melihat detail.'));
        $('#ViewKunjungan').removeClass('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
        TabelKunjungan();
    }

    // ---------- Select2 dasar ----------
    function hancurkanSelect2($container) {
        $container.find('select.select2-hidden-accessible').each(function () {
            $(this).select2('destroy');
        });
    }

    function select2Ajax(url, extraData) {
        return {
            url: url,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return $.extend({ keyword: params.term || '', page: params.page || 1 }, extraData || {});
            },
            processResults: function (data) {
                return {
                    results: Array.isArray(data.results) ? data.results : [],
                    pagination: { more: !!(data.pagination && data.pagination.more) }
                };
            },
            cache: true
        };
    }

    // Input manual (tags) dibatasi panjang kolom database.
    // Catatan: jQuery 4 tidak lagi menyediakan $.trim, gunakan String.prototype.trim.
    function createTagFactory(maxLength) {
        return function (params) {
            const term = String(params.term || '').trim();
            if (term === '' || term.length > maxLength) {
                return null;
            }
            return { id: term, text: term, newTag: true };
        };
    }

    // ---------- Tanggal dan jam sekarang sesuai zona waktu pengguna ----------
    function waktuSekarang(timezone) {
        const pad = function (value) {
            return String(value).padStart(2, '0');
        };
        try {
            const parts = {};
            new Intl.DateTimeFormat('en-CA', {
                timeZone: timezone || undefined,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }).formatToParts(new Date()).forEach(function (part) {
                parts[part.type] = part.value;
            });
            return { date: parts.year + '-' + parts.month + '-' + parts.day, time: parts.hour + ':' + parts.minute };
        } catch (error) {
            const now = new Date();
            return {
                date: now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()),
                time: pad(now.getHours()) + ':' + pad(now.getMinutes())
            };
        }
    }

    // ---------- Ringkasan pasien terpilih ----------
    function tampilkanInfoPasien($form, data) {
        const $info = $form.find('.encounter-patient-info').empty();
        if (!data || !data.rm) {
            return;
        }
        const rows = [
            ['No.RM', data.rm],
            ['Nama', data.name],
            ['NIK', data.nik],
            ['Kategori Pasien', data.category]
        ];
        const $box = $('<div>').addClass('border rounded p-2 small bg-light');
        rows.forEach(function (row) {
            $box.append(
                $('<div>').addClass('row').append(
                    $('<div>').addClass('col-4 text-muted').text(row[0]),
                    $('<div>').addClass('col-8 text-break').text(row[1] || '-')
                )
            );
        });
        $info.append($box);
    }

    // ---------- Kelas, ruang, dan tempat tidur bertingkat ----------
    function inpatientSelect($form, level) {
        return $form.find('.encounter-inpatient[data-level="' + level + '"]');
    }

    function resetInpatientSelect($select, level, disabled) {
        $select.empty().append(new Option(INPATIENT_PLACEHOLDERS[level], ''));
        $select.prop('disabled', disabled);
    }

    function loadInpatientOptions($form, level, parentId, selectedId, state) {
        const $select = inpatientSelect($form, level);
        if (state.requests[level]) {
            state.requests[level].abort();
        }
        resetInpatientSelect($select, level, level !== 'class');

        const request = $.ajax({
            type: 'GET',
            url: BASE_URL + 'ListInpatient.php',
            dataType: 'json',
            data: { level: level, parent_id: parentId || '', selected_id: selectedId || '' }
        });
        state.requests[level] = request;

        return request.then(function (response) {
            if (response.status !== 'success' || !Array.isArray(response.data)) {
                return $.Deferred().reject({ responseJSON: response }).promise();
            }
            response.data.forEach(function (item) {
                $select.append(new Option(item.name, item.id));
            });
            $select.prop('disabled', level !== 'class' && !parentId);
            if (selectedId) {
                $select.val(String(selectedId));
            }
            return response.data;
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                tampilkanAlert(notifikasiForm($form), pesanErrorRequest(xhr, 'Gagal memuat daftar ruang rawat.'));
            }
        });
    }

    function initializeInpatient($form) {
        const $fields = $form.find('.encounter-inpatient-fields');
        if (!$fields.length) {
            return;
        }
        const selected = {
            class: parseInt($fields.attr('data-class-id'), 10) || 0,
            room: parseInt($fields.attr('data-room-id'), 10) || 0,
            bed: parseInt($fields.attr('data-bed-id'), 10) || 0
        };
        const state = { requests: {} };

        // Perubahan tingkat atas mengosongkan tingkat di bawahnya
        INPATIENT_LEVELS.forEach(function (level, index) {
            inpatientSelect($form, level).off('change.encounterInpatient').on('change.encounterInpatient', function () {
                INPATIENT_LEVELS.slice(index + 1).forEach(function (childLevel) {
                    resetInpatientSelect(inpatientSelect($form, childLevel), childLevel, true);
                });
                const nextLevel = INPATIENT_LEVELS[index + 1];
                if (nextLevel && this.value) {
                    loadInpatientOptions($form, nextLevel, this.value, '', state);
                }
            });
        });

        // Muat pilihan tersimpan secara berurutan (form edit)
        loadInpatientOptions($form, 'class', '', selected.class, state)
            .then(function () {
                return selected.class ? loadInpatientOptions($form, 'room', selected.class, selected.room, state) : null;
            })
            .then(function () {
                return selected.room ? loadInpatientOptions($form, 'bed', selected.room, selected.bed, state) : null;
            });
    }

    // ---------- Asuransi: aktif bila dicentang, dikosongkan bila tidak ----------
    function terapkanAsuransi($form) {
        const checked = $form.find('.encounter-assurance').is(':checked');
        const $name = $form.find('.encounter-select2-assurance');
        const $number = $form.find('.encounter-assurance-number');
        $name.prop('disabled', !checked);
        $number.prop('disabled', !checked);
        if (!checked) {
            $name.val(null).trigger('change');
            $number.val('');
        }
    }

    // ---------- Kirim ke SATUSEHAT: kosongkan dan nonaktifkan ID Encounter ----------
    function terapkanKirimSatusehat($form) {
        const checked = $form.find('.encounter-send-satusehat').is(':checked');
        const $ihs = $form.find('.encounter-ihs');
        $ihs.prop('disabled', checked).val(checked ? '' : ($ihs.attr('data-saved') || ''));
    }

    // ---------- Inisialisasi seluruh komponen form tambah/edit kunjungan ----------
    function initializeEncounterForm($form, $modal) {
        const $patient = $form.find('.encounter-select2-patient');
        $patient.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Cari No.RM, nama, atau NIK pasien...',
            ajax: select2Ajax(BASE_URL + 'Select2Pasien.php')
        });
        const $selected = $patient.find('option:selected');
        if ($selected.length && $selected.val()) {
            tampilkanInfoPasien($form, {
                rm: $selected.attr('data-rm'),
                name: $selected.attr('data-name'),
                nik: $selected.attr('data-nik'),
                category: $selected.attr('data-category')
            });
        }

        $form.find('.encounter-select2-dpjp').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Cari tenaga medis...',
            allowClear: true,
            ajax: select2Ajax(BASE_URL + 'Select2Dpjp.php')
        });

        $form.find('.encounter-select2-assurance').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Pilih atau ketik nama asuransi...',
            allowClear: true,
            tags: true,
            createTag: createTagFactory(100),
            ajax: select2Ajax(BASE_URL + 'Select2Asuransi.php')
        });

        // Episode Of Care: hanya milik pasien terpilih (patientId dibaca saat pencarian)
        const $episode = $form.find('.encounter-select2-eoc');
        $episode.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Pilih episode of care (opsional)...',
            allowClear: true,
            language: {
                noResults: function () {
                    return $patient.val() ? 'Pasien belum memiliki episode of care' : 'Pilih pasien terlebih dahulu';
                }
            },
            ajax: $.extend(select2Ajax(BASE_URL + 'Select2EpisodeOfCare.php'), {
                cache: false,
                data: function (params) {
                    return {
                        keyword: params.term || '',
                        page: params.page || 1,
                        patientId: $patient.val() || '',
                        selected: $episode.attr('data-selected') || ''
                    };
                }
            })
        });

        initializeInpatient($form);
        terapkanAsuransi($form);
        terapkanKirimSatusehat($form);
    }

    // ---------- Kirim form tambah/edit kunjungan ----------
    function kirimFormKunjungan($form, endpoint, $modal, $button, isCreate) {
        const $notification = notifikasiForm($form);
        const buttonText = $button.html();

        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            url: endpoint,
            type: 'POST',
            data: new FormData($form[0]),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menyimpan data kunjungan.');
                    return;
                }
                $modal.modal('hide');
                tampilkanToast(response.message, !!response.warning);
                if (isCreate) {
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val('1');
                }
                if (sectionDetailAktif()) {
                    muatDetailSection(true);
                } else {
                    TabelKunjungan();
                }
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    }

    // ---------- Memuat fragmen HTML ke dalam modal ----------
    function muatFragmen(url, data, $target, loadingText, pesanGagal, onSuccess) {
        $target.html($('<div>').addClass('text-muted').text(loadingText));
        $.ajax({
            type: 'POST',
            url: url,
            data: data,
            success: function (html) {
                $target.html(html);
                if (typeof onSuccess === 'function') {
                    onSuccess();
                }
            },
            error: function (xhr) {
                tampilkanErrorHtml($target, xhr, pesanGagal);
            }
        });
    }

    // ====================================================================
    // FORM TAMBAH PASIEN (mengikuti fitur Pasien, memakai endpoint _Page/Pasien)
    // ====================================================================

    function regionSelect($form, level) {
        return $form.find('.patient-region[data-level="' + level + '"]');
    }

    function resetRegionSelect($select, level, disabled) {
        $select.empty().append(new Option(REGION_PLACEHOLDERS[level], ''));
        $select.prop('disabled', disabled).trigger('change.select2');
    }

    function loadRegionOptions($form, level, parentId, state) {
        const $select = regionSelect($form, level);
        if (state.requests[level]) {
            state.requests[level].abort();
        }
        resetRegionSelect($select, level, level !== 'province');

        const request = $.ajax({
            type: 'GET',
            url: PATIENT_URL + 'ListWilayah.php',
            dataType: 'json',
            data: { level: level, parent_id: parentId || '' }
        });
        state.requests[level] = request;

        return request.then(function (response) {
            if (response.status !== 'success' || !Array.isArray(response.data)) {
                return $.Deferred().reject({ responseJSON: response }).promise();
            }
            response.data.forEach(function (region) {
                $select.append(new Option(region.name, region.id));
            });
            $select.prop('disabled', level !== 'province' && !parentId).trigger('change.select2');
            return response.data;
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                tampilkanAlert(notifikasiForm($form), pesanErrorRequest(xhr, 'Gagal memuat daftar wilayah.'));
            }
        });
    }

    function initializeRegions($form, $modal) {
        const state = { requests: {} };
        REGION_LEVELS.forEach(function (level, index) {
            regionSelect($form, level).select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $modal,
                placeholder: REGION_PLACEHOLDERS[level],
                allowClear: true
            }).off('change.encounterRegion').on('change.encounterRegion', function () {
                REGION_LEVELS.slice(index + 1).forEach(function (childLevel) {
                    resetRegionSelect(regionSelect($form, childLevel), childLevel, true);
                });
                const nextLevel = REGION_LEVELS[index + 1];
                if (nextLevel && this.value) {
                    loadRegionOptions($form, nextLevel, this.value, state);
                }
            });
        });
        loadRegionOptions($form, 'province', '', state);
    }

    // Kategori bayi: aktifkan No.RM Ibu dan kunci NIK
    function terapkanKategoriBayi($form) {
        const isInfant = $form.find('.patient-is-infant').val() === '1';
        const $mother = $form.find('.patient-select2-mother');
        const $nik = $form.find('.patient-nik');

        $mother.prop('disabled', !isInfant);
        $nik.prop('readonly', isInfant);
        if (!isInfant) {
            $mother.val(null).trigger('change.select2');
        } else {
            const selected = $mother.find('option:selected');
            $nik.val(selected.length ? (selected.attr('data-nik') || '') : '');
        }
        $nik.trigger('input');
    }

    function initializeDropzone($form) {
        const $dropzone = $form.find('.dropzone-patient');
        const $input = $form.find('input[type="file"][name="photo"]');
        if (!$dropzone.length || !$input.length) {
            return;
        }
        const $text = $dropzone.find('.patient-photo-text');
        const defaultText = $dropzone.attr('data-default-text') || $text.text();

        $dropzone.off('.encounterDropzone')
            .on('click.encounterDropzone', function () {
                $input.trigger('click');
            })
            .on('keydown.encounterDropzone', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    $input.trigger('click');
                }
            })
            .on('dragover.encounterDropzone', function (event) {
                event.preventDefault();
                $dropzone.addClass('drag-over');
            })
            .on('dragleave.encounterDropzone', function () {
                $dropzone.removeClass('drag-over');
            })
            .on('drop.encounterDropzone', function (event) {
                event.preventDefault();
                $dropzone.removeClass('drag-over');
                const files = event.originalEvent.dataTransfer.files;
                if (files.length) {
                    const transfer = new DataTransfer();
                    transfer.items.add(files[0]);
                    $input[0].files = transfer.files;
                    $input.trigger('change');
                }
            });

        $input.off('.encounterDropzone').on('change.encounterDropzone', function () {
            const file = this.files && this.files[0];
            if (!file) {
                $text.text(defaultText);
                return;
            }
            const extension = (file.name.split('.').pop() || '').toLowerCase();
            if (file.size > MAX_PHOTO_BYTES || PHOTO_EXTENSIONS.indexOf(extension) === -1) {
                this.value = '';
                $text.text(defaultText);
                tampilkanAlert(notifikasiForm($form), 'Ukuran foto maksimal 2 MB dengan format JPG, PNG, GIF, atau WEBP.');
                return;
            }
            notifikasiForm($form).empty();
            $text.text(file.name);
        });
    }

    function initializePatientForm($form, $modal) {
        $form.find('.patient-select2-mother').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Cari No.RM atau nama ibu...',
            allowClear: true,
            ajax: select2Ajax(PATIENT_URL + 'Select2NoRM.php', { mode: 'mother' })
        });
        $form.find('.patient-select2-old').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Cari atau ketik No.RM lama...',
            allowClear: true,
            tags: true,
            createTag: createTagFactory(20),
            ajax: select2Ajax(PATIENT_URL + 'Select2NoRM.php', { mode: 'old' })
        });
        $form.find('.patient-select2-distinct').each(function () {
            const $select = $(this);
            $select.select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $modal,
                placeholder: 'Pilih atau ketik...',
                allowClear: true,
                tags: true,
                createTag: createTagFactory(parseInt($select.attr('data-maxlength'), 10) || 20),
                ajax: select2Ajax(PATIENT_URL + 'Select2Distinct.php', { field: $select.attr('data-field') })
            });
        });
        initializeRegions($form, $modal);
        initializeDropzone($form);
        terapkanKategoriBayi($form);
    }

    function resetPatientForm() {
        const $form = $('#ProsesTambahPasien');
        if (!$form.length) {
            return;
        }
        hancurkanSelect2($form);
        $form[0].reset();
        $form.find('.patient-select2-mother, .patient-select2-old, .patient-select2-distinct').empty();
        $form.find('.patient-ihs-result').empty();
        $form.find('.dropzone-patient .patient-photo-text').text($form.find('.dropzone-patient').attr('data-default-text'));
        REGION_LEVELS.forEach(function (level) {
            resetRegionSelect(regionSelect($form, level), level, level !== 'province');
        });
        $('#NotifikasiTambahPasien').empty();
    }

    // Memilih pasien yang baru ditambahkan pada form tambah kunjungan
    function pilihPasienBaru(patientId) {
        const $form = $('#ProsesTambah');
        $.ajax({
            type: 'GET',
            url: BASE_URL + 'Select2Pasien.php',
            dataType: 'json',
            data: { id: patientId },
            success: function (response) {
                const item = Array.isArray(response.results) ? response.results[0] : null;
                if (!item) {
                    return;
                }
                const $select = $form.find('.encounter-select2-patient');
                $select.find('option[value="' + item.id + '"]').remove();
                $select.append(new Option(item.text, item.id, true, true)).trigger('change');
                tampilkanInfoPasien($form, item);
            }
        });
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // ---------- Dropdown opsi dipindah ke body agar tidak terpotong ----------
    $(document).on('show.bs.dropdown', '#ViewKunjungan .app-table-wrap .dropdown, #ViewDetailKunjungan .table-responsive .dropdown', function () {
        const $menu = $(this).children('.dropdown-menu').first();
        if (!$menu.length || $menu.data('encounterDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('encounter-dropdown-menu');
        $menu.before(placeholder);
        $menu.data('encounterDropdownPlaceholder', placeholder);
        $('body').append($menu);
    });
    $(document).on('hidden.bs.dropdown', '#ViewKunjungan .app-table-wrap .dropdown, #ViewDetailKunjungan .table-responsive .dropdown', function () {
        const $menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('encounterDropdownPlaceholder');
        }).first();
        const placeholder = $menu.data('encounterDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore($menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        $menu.removeData('encounterDropdownPlaceholder');
    });

    // ---------- Tabel, filter, dan paging ----------
    TabelKunjungan();

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').trigger('focus');
    });
    $('#ProsesFilter').on('submit', function (event) {
        event.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelKunjungan();
    });
    $('#kunjungan_next_page').on('click', function () {
        const page = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(page + 1);
        TabelKunjungan();
    });
    $('#kunjungan_previous_page').on('click', function () {
        const page = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, page - 1));
        TabelKunjungan();
    });

    // ---------- Field form kunjungan ----------
    $(document).on('input', '.encounter-numeric, #ProsesTambahPasien .patient-numeric', function () {
        const digits = this.value.replace(/[^0-9]/g, '');
        if (digits !== this.value) {
            this.value = digits;
        }
    });
    $(document).on('select2:select', '.encounter-select2-patient', function (event) {
        const $form = $(this).closest('form');
        tampilkanInfoPasien($form, event.params ? event.params.data : null);
        // Episode Of Care terikat pasien: kosongkan bila pasien diganti
        $form.find('.encounter-select2-eoc').val(null).trigger('change');
    });
    $(document).on('change', '.encounter-assurance', function () {
        terapkanAsuransi($(this).closest('form'));
    });
    $(document).on('change', '.encounter-send-satusehat', function () {
        terapkanKirimSatusehat($(this).closest('form'));
    });

    // ---------- Generate kode kunjungan ----------
    $(document).on('click', '.encounter-generate-code', function () {
        const $button = $(this);
        const $form = $button.closest('form');
        const buttonText = $button.html();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'GET',
            url: BASE_URL + 'GenerateKode.php',
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert(notifikasiForm($form), response.message || 'Gagal membuat kode kunjungan.');
                    return;
                }
                $form.find('[name="EncounterCode"]').val(response.EncounterCode).trigger('focus');
                tampilkanToast('Kode kunjungan berhasil dibuat.');
            },
            error: function (xhr) {
                tampilkanAlert(notifikasiForm($form), pesanErrorRequest(xhr, 'Gagal membuat kode kunjungan.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ---------- Tambah Kunjungan ----------
    $('#ModalTambah').on('shown.bs.modal', function (event) {
        // Abaikan event dari modal lain yang menumpuk di atasnya
        if (event.target !== this || $(this).data('encounterInitialized')) {
            return;
        }
        const $form = $('#ProsesTambah');
        const now = waktuSekarang($form.attr('data-timezone'));
        $form.find('.encounter-date').val(now.date);
        $form.find('.encounter-time').val(now.time);
        $('#NotifikasiTambah').empty();
        initializeEncounterForm($form, $('#ModalTambah'));
        $(this).data('encounterInitialized', true);
    }).on('hidden.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        const $form = $('#ProsesTambah');
        hancurkanSelect2($form);
        $form[0].reset();
        $form.find('.encounter-select2-patient, .encounter-select2-dpjp, .encounter-select2-assurance, .encounter-select2-eoc').empty();
        $form.find('.encounter-patient-info').empty();
        INPATIENT_LEVELS.forEach(function (level) {
            resetInpatientSelect(inpatientSelect($form, level), level, level !== 'class');
        });
        $('#NotifikasiTambah').empty();
        $(this).removeData('encounterInitialized');
    });
    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimFormKunjungan($(this), BASE_URL + 'ProsesTambah.php', $('#ModalTambah'), $('#ButtonTambah'), true);
    });

    // ---------- Tambah Pasien (modal berlapis di atas tambah kunjungan) ----------
    $(document).on('click', '.encounter-add-patient', function () {
        $('#ModalTambahPasien').modal('show');
    });
    $('#ModalTambahPasien').on('show.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        $(this).css('z-index', 1065);
    }).on('shown.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        // Backdrop modal kedua berada di antara modal kunjungan dan modal pasien
        $('.modal-backdrop').last().css('z-index', 1060);
        $('#NotifikasiTambahPasien').empty();
        initializePatientForm($('#ProsesTambahPasien'), $('#ModalTambahPasien'));
        $('#noMedicalRecord_pasien').trigger('focus');
    }).on('hidden.bs.modal', function (event) {
        if (event.target !== this) {
            return;
        }
        resetPatientForm();
        // Modal kunjungan masih terbuka: kembalikan kunci scroll body dan fokus
        if ($('.modal.show').length) {
            $('body').addClass('modal-open');
            $('#ModalTambah').trigger('focus');
        }
    });

    $(document).on('input', '#ProsesTambahPasien .patient-nik', function () {
        $(this).closest('form').find('.patient-search-ihs').prop('disabled', !/^[0-9]{16}$/.test(this.value));
    });
    $(document).on('change', '#ProsesTambahPasien .patient-is-infant', function () {
        const $form = $(this).closest('form');
        $form.find('.patient-ihs-result').empty();
        terapkanKategoriBayi($form);
    });
    $(document).on('select2:select', '#ProsesTambahPasien .patient-select2-mother', function (event) {
        const data = event.params && event.params.data ? event.params.data : {};
        $(this).find('option:selected').attr('data-nik', data.nik || '');
        $(this).closest('form').find('.patient-nik').val(data.nik || '').trigger('input');
    });
    $(document).on('select2:clear', '#ProsesTambahPasien .patient-select2-mother', function () {
        $(this).closest('form').find('.patient-nik').val('').trigger('input');
    });

    // Generate No.RM pasien
    $(document).on('click', '#ProsesTambahPasien .patient-generate-rm', function () {
        const $button = $(this);
        const $form = $button.closest('form');
        const buttonText = $button.html();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'GET',
            url: PATIENT_URL + 'GenerateNoRM.php',
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert(notifikasiForm($form), response.message || 'Gagal membuat No.RM.');
                    return;
                }
                $form.find('[name="noMedicalRecord"]').val(response.noMedicalRecord).trigger('focus');
            },
            error: function (xhr) {
                tampilkanAlert(notifikasiForm($form), pesanErrorRequest(xhr, 'Gagal membuat No.RM.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // Cari IHS pasien dari SATUSEHAT berdasarkan NIK
    $(document).on('click', '#ProsesTambahPasien .patient-search-ihs', function () {
        const $button = $(this);
        const $form = $button.closest('form');
        const $result = $form.find('.patient-ihs-result');
        const nik = ($form.find('.patient-nik').val() || '').trim();
        if (!/^[0-9]{16}$/.test(nik)) {
            tampilkanAlert($result, 'Isi NIK 16 digit terlebih dahulu.');
            return;
        }

        const buttonText = $button.html();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mencari...');
        $result.empty();
        $.ajax({
            type: 'POST',
            url: PATIENT_URL + 'SearchPatientByNik.php',
            dataType: 'json',
            data: {
                nik: nik,
                isInfant: $form.find('.patient-is-infant').val(),
                csrf_token: $form.find('[name="csrf_token"]').val()
            },
            success: function (response) {
                const candidates = Array.isArray(response.candidates) ? response.candidates : [];
                if (response.status !== 'success' || !candidates.length) {
                    tampilkanAlert($result, response.message || 'ID IHS tidak ditemukan.');
                    return;
                }
                if (candidates.length === 1) {
                    $form.find('[name="satuSehatCode"]').val(candidates[0].id);
                    tampilkanAlert($result, 'ID IHS ditemukan: ' + candidates[0].id, 'alert-success');
                    return;
                }
                const $list = $('<div>').addClass('list-group');
                candidates.forEach(function (candidate) {
                    $list.append(
                        $('<button>').attr('type', 'button').addClass('list-group-item list-group-item-action patient-ihs-candidate')
                            .attr('data-ihs', candidate.id)
                            .text(candidate.id + ' - ' + (candidate.name || '-') + ' (' + (candidate.birthDate || '-') + ')')
                    );
                });
                $result.empty().append($('<div>').addClass('small text-muted mb-1').text('Pilih salah satu pasien SATUSEHAT:'), $list);
            },
            error: function (xhr) {
                tampilkanAlert($result, pesanErrorRequest(xhr, 'Gagal mencari data pasien di SATUSEHAT.'));
            },
            complete: function () {
                $button.html(buttonText).prop('disabled', !/^[0-9]{16}$/.test(($form.find('.patient-nik').val() || '').trim()));
            }
        });
    });
    $(document).on('click', '#ProsesTambahPasien .patient-ihs-candidate', function () {
        const $form = $(this).closest('form');
        const ihs = $(this).attr('data-ihs');
        $form.find('[name="satuSehatCode"]').val(ihs);
        tampilkanAlert($form.find('.patient-ihs-result'), 'ID IHS dipilih: ' + ihs, 'alert-success');
    });

    // Simpan pasien baru, lalu kembali ke modal tambah kunjungan dengan pasien terpilih
    $('#ProsesTambahPasien').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#ButtonTambahPasien');
        const buttonText = $button.html();
        const $notification = $('#NotifikasiTambahPasien');
        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            url: PATIENT_URL + 'ProsesTambah.php',
            type: 'POST',
            data: new FormData(this),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menyimpan data pasien.');
                    return;
                }
                $('#ModalTambahPasien').modal('hide');
                tampilkanToast(response.message);
                if (response.patientId) {
                    pilihPasienBaru(response.patientId);
                }
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ---------- Detail Kunjungan (modal ringkas) ----------
    $(document).on('click', '.encounter-detail', function (event) {
        event.preventDefault();
        const encounterId = $(this).data('id');
        $('#ButtonSelengkapnya').prop('disabled', true).attr('data-id', encounterId);
        $('#ModalDetail').modal('show');
        muatFragmen(BASE_URL + 'FormDetail.php', { encounterId: encounterId }, $('#FormDetail'), 'Memuat detail kunjungan...', 'Gagal memuat detail kunjungan.', function () {
            $('#ButtonSelengkapnya').prop('disabled', false);
        });
    });
    $('#ButtonSelengkapnya').on('click', function () {
        const encounterId = $(this).attr('data-id');
        if (!encounterId) {
            return;
        }
        $('#ModalDetail').one('hidden.bs.modal', function () {
            tampilkanSectionDetail(encounterId);
        }).modal('hide');
    });
    $(document).on('click', '.encounter-back', function (event) {
        event.preventDefault();
        tampilkanSectionData();
    });

    // ---------- Detail Pasien (klik No.RM) ----------
    $(document).on('click', '.encounter-patient-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailPasien').modal('show');
        muatFragmen(PATIENT_URL + 'FormDetail.php', { patientId: $(this).data('patient-id') }, $('#FormDetailPasien'), 'Memuat detail pasien...', 'Gagal memuat detail pasien.');
    });

    // ---------- Edit ----------
    $(document).on('click', '.encounter-edit', function (event) {
        event.preventDefault();
        const encounterId = $(this).attr('data-id') || $(this).data('id');
        if (!encounterId) {
            return;
        }
        $('#NotifikasiEdit').empty();
        hancurkanSelect2($('#FormEdit'));
        $('#ModalEdit').modal('show');
        muatFragmen(BASE_URL + 'FormEdit.php', { encounterId: encounterId }, $('#FormEdit'), 'Memuat formulir edit...', 'Gagal memuat formulir edit kunjungan.', function () {
            initializeEncounterForm($('#ProsesEdit'), $('#ModalEdit'));
        });
    });
    $('#ModalEdit').on('hidden.bs.modal', function () {
        hancurkanSelect2($('#FormEdit'));
        $('#FormEdit').empty();
        $('#NotifikasiEdit').empty();
    });
    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimFormKunjungan($(this), BASE_URL + 'ProsesEdit.php', $('#ModalEdit'), $('#ButtonEdit'), false);
    });

    // ---------- Hapus ----------
    $(document).on('click', '.encounter-delete', function (event) {
        event.preventDefault();
        const encounterId = $(this).attr('data-id') || $(this).data('id');
        if (!encounterId) {
            return;
        }
        $('#NotifikasiHapus').empty();
        $('#ModalHapus').modal('show');
        muatFragmen(BASE_URL + 'FormHapus.php', { encounterId: encounterId }, $('#FormHapus'), 'Memuat data kunjungan...', 'Gagal memuat data penghapusan.');
    });
    $('#ModalHapus').on('hidden.bs.modal', function () {
        $('#FormHapus').empty();
        $('#NotifikasiHapus').empty();
    });
    $('#ProsesHapus').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#ButtonHapus');
        const buttonText = $button.html();
        const $notification = $('#NotifikasiHapus');
        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesHapus.php',
            data: new FormData(this),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menghapus data kunjungan.');
                    return;
                }
                $('#ModalHapus').modal('hide');
                tampilkanToast(response.message);
                // Setelah hapus dari section detail, kembali ke data kunjungan
                if (sectionDetailAktif()) {
                    tampilkanSectionData();
                } else {
                    TabelKunjungan();
                }
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ---------- Detail Encounter SATUSEHAT (klik ID Encounter) ----------
    $(document).on('click', '.encounter-ihs-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailEncounter').modal('show');
        muatFragmen(BASE_URL + 'FormDetailEncounter.php', { encounterId: $(this).data('id') }, $('#FormDetailEncounter'), 'Memuat data SATUSEHAT...', 'Gagal memuat detail encounter.');
    });

    // ---------- Performer: tambah, edit, hapus ----------
    function bukaModalPerformer(data) {
        const isEdit = !!data.performerId;
        $('#ModalPerformerTitle').html(isEdit
            ? '<i class="bi bi-pencil"></i> Edit Performer'
            : '<i class="bi bi-person-plus"></i> Tambah Performer');
        $('#performer_encounter_id').val(data.encounterId);
        $('#performer_id').val(data.performerId || '');
        $('#performerType').val(data.type || 'ATND');

        // DPJP kunjungan yang sudah terkirim ke SATUSEHAT: peran dikunci pada ATND
        $('#performerType option').prop('disabled', function () {
            return !!data.lockType && this.value !== 'ATND';
        });
        $('#performerLockNotice').toggleClass('d-none', !data.lockType);

        const $personel = $('#performerPersonel').empty();
        if (data.personelId) {
            $personel.append(new Option(data.personelText || '', data.personelId, true, true));
        }
        $('#NotifikasiPerformer').empty();
        $('#ModalPerformer').modal('show');
    }

    $('#ModalPerformer').on('shown.bs.modal', function () {
        $('#performerPersonel').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $('#ModalPerformer'),
            placeholder: 'Cari tenaga kesehatan...',
            ajax: select2Ajax(BASE_URL + 'Select2Dpjp.php')
        });
    }).on('hidden.bs.modal', function () {
        hancurkanSelect2($('#ProsesPerformer'));
        $('#ProsesPerformer')[0].reset();
        $('#performerType option').prop('disabled', false);
        $('#performerLockNotice').addClass('d-none');
        $('#performerPersonel').empty();
        $('#NotifikasiPerformer').empty();
    });

    $(document).on('click', '.encounter-performer-detail', function (event) {
        event.preventDefault();
        $('#ModalDetailPerformer').modal('show');
        muatFragmen(
            BASE_URL + 'FormDetailPerformer.php',
            { encounterId: $(this).data('encounter-id'), encounterPerformerId: $(this).data('id') },
            $('#FormDetailPerformer'),
            'Memuat detail performer...',
            'Gagal memuat detail performer.'
        );
    });

    $(document).on('click', '.encounter-performer-add', function (event) {
        event.preventDefault();
        bukaModalPerformer({ encounterId: $(this).data('encounter-id') });
    });
    $(document).on('click', '.encounter-performer-edit', function (event) {
        event.preventDefault();
        const $link = $(this);
        bukaModalPerformer({
            encounterId: $link.data('encounter-id'),
            performerId: $link.data('id'),
            type: $link.attr('data-type'),
            lockType: $link.attr('data-lock-type') === '1',
            personelId: $link.data('personel-id'),
            personelText: $link.attr('data-personel-text')
        });
    });
    $('#ProsesPerformer').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#ButtonPerformer');
        const buttonText = $button.html();
        const $notification = $('#NotifikasiPerformer');
        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesPerformer.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menyimpan performer.');
                    return;
                }
                $('#ModalPerformer').modal('hide');
                tampilkanToast(response.message, !!response.warning);
                muatDetailSection(true);
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    $(document).on('click', '.encounter-performer-delete', function (event) {
        event.preventDefault();
        const $link = $(this);
        $('#hapus_performer_encounter_id').val($link.data('encounter-id'));
        $('#hapus_performer_id').val($link.data('id'));
        $('#hapus_performer_type').text($link.attr('data-type-label') || '-');
        $('#hapus_performer_name').text($link.attr('data-name') || '-');
        $('#NotifikasiHapusPerformer').empty();
        $('#ModalHapusPerformer').modal('show');
    });
    $('#ProsesHapusPerformer').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#ButtonHapusPerformer');
        const buttonText = $button.html();
        const $notification = $('#NotifikasiHapusPerformer');
        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesHapusPerformer.php',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menghapus performer.');
                    return;
                }
                $('#ModalHapusPerformer').modal('hide');
                tampilkanToast(response.message);
                muatDetailSection(true);
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ---------- Ekspor ----------
    $('#ModalExport').on('shown.bs.modal', function () {
        $('#encounterExportCount').text('-');
        $.ajax({
            type: 'GET',
            url: BASE_URL + 'JumlahData.php',
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#encounterExportCount').text(Number(response.total).toLocaleString('id-ID'));
                    $('#encounterExportNotice').empty();
                } else {
                    tampilkanAlert($('#encounterExportNotice'), response.message || 'Gagal memuat jumlah data.');
                }
            },
            error: function (xhr) {
                tampilkanAlert($('#encounterExportNotice'), pesanErrorRequest(xhr, 'Gagal memuat jumlah data.'));
            }
        });
    });
});

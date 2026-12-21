$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    const BASE_URL = '_Page/Pasien/';
    const MAX_PHOTO_BYTES = 2 * 1024 * 1024;
    const MAX_IMPORT_BYTES = 2 * 1024 * 1024;
    const PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    const IMPORT_EXTENSIONS = ['xlsx', 'xls'];
    const LOADING_HTML = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
    const REGION_LEVELS = ['province', 'city', 'district', 'village'];
    const REGION_PLACEHOLDERS = {
        province: 'Pilih provinsi',
        city: 'Pilih kabupaten/kota',
        district: 'Pilih kecamatan',
        village: 'Pilih desa/kelurahan'
    };

    // ---------- Notifikasi ----------
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan || 'Proses berhasil.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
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
        return $form.attr('id') === 'ProsesEdit' ? $('#NotifikasiEdit') : $('#NotifikasiTambah');
    }

    // ---------- Tabel dan paging ----------
    function TabelPasien() {
        const target = $('#tabel_pasien');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelPasien.php',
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
                    $('#pasien_page_info').text(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) {
                        $('#page_filter').val(currentPage);
                    }
                    $('#pasien_previous_page').prop('disabled', currentPage <= 1);
                    $('#pasien_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 100);
            },
            error: function (xhr) {
                target.removeClass('blur-loading').css('opacity', '1').empty().append(
                    $('<tr>').append(
                        $('<td>').attr('colspan', 10).addClass('text-center text-danger py-4')
                            .text(pesanErrorRequest(xhr, 'Gagal memuat data pasien.'))
                    )
                );
            }
        });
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

    // ---------- Wilayah bertingkat (select + select2 pencarian) ----------
    function regionSelect($form, level) {
        return $form.find('.patient-region[data-level="' + level + '"]');
    }

    function resetRegionSelect($select, level, disabled) {
        $select.empty().append(new Option(REGION_PLACEHOLDERS[level], ''));
        $select.prop('disabled', disabled).trigger('change.select2');
    }

    function loadRegionOptions($form, level, parentId, selectedId, state) {
        const $select = regionSelect($form, level);
        if (state.requests[level]) {
            state.requests[level].abort();
        }
        resetRegionSelect($select, level, level !== 'province');

        const request = $.ajax({
            type: 'GET',
            url: BASE_URL + 'ListWilayah.php',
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
            $select.prop('disabled', level !== 'province' && !parentId);
            if (selectedId) {
                $select.val(String(selectedId));
            }
            $select.trigger('change.select2');
            return response.data;
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                tampilkanAlert(notifikasiForm($form), pesanErrorRequest(xhr, 'Gagal memuat daftar wilayah.'));
            }
        });
    }

    function initializeRegions($form, $modal) {
        const $fields = $form.find('.patient-region-fields');
        if (!$fields.length) {
            return;
        }
        const selected = {
            province: parseInt($fields.attr('data-province-id'), 10) || 0,
            city: parseInt($fields.attr('data-city-id'), 10) || 0,
            district: parseInt($fields.attr('data-district-id'), 10) || 0,
            village: parseInt($fields.attr('data-village-id'), 10) || 0
        };
        const state = { requests: {}, restoring: true };

        // Select2 untuk pencarian pada setiap tingkat wilayah
        REGION_LEVELS.forEach(function (level) {
            regionSelect($form, level).select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $modal,
                placeholder: REGION_PLACEHOLDERS[level],
                allowClear: true
            });
        });

        // Perubahan tingkat atas mengosongkan tingkat di bawahnya
        REGION_LEVELS.forEach(function (level, index) {
            regionSelect($form, level).off('change.patientRegion').on('change.patientRegion', function () {
                if (state.restoring) {
                    return;
                }
                REGION_LEVELS.slice(index + 1).forEach(function (childLevel) {
                    resetRegionSelect(regionSelect($form, childLevel), childLevel, true);
                });
                const nextLevel = REGION_LEVELS[index + 1];
                if (nextLevel && this.value) {
                    loadRegionOptions($form, nextLevel, this.value, '', state);
                }
            });
        });

        // Muat ulang pilihan tersimpan secara berurutan (untuk form edit)
        loadRegionOptions($form, 'province', '', selected.province, state)
            .then(function () {
                return selected.province ? loadRegionOptions($form, 'city', selected.province, selected.city, state) : null;
            })
            .then(function () {
                return selected.city ? loadRegionOptions($form, 'district', selected.city, selected.district, state) : null;
            })
            .then(function () {
                return selected.district ? loadRegionOptions($form, 'village', selected.district, selected.village, state) : null;
            })
            .always(function () {
                state.restoring = false;
            });
    }

    // ---------- Kategori bayi: aktifkan No.RM Ibu dan kunci NIK ----------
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

    // ---------- Inisialisasi seluruh komponen form tambah/edit ----------
    function initializePatientForm($form, $modal) {
        const excludeId = $form.find('[name="patientId"]').val() || '';

        // No.RM Ibu: hanya pasien bukan bayi
        $form.find('.patient-select2-mother').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Cari No.RM atau nama ibu...',
            allowClear: true,
            ajax: select2Ajax(BASE_URL + 'Select2NoRM.php', { mode: 'mother', exclude_id: excludeId })
        });

        // No.RM Lama: pencarian dari database dengan input manual
        $form.find('.patient-select2-old').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $modal,
            placeholder: 'Cari atau ketik No.RM lama...',
            allowClear: true,
            tags: true,
            createTag: createTagFactory(20),
            ajax: select2Ajax(BASE_URL + 'Select2NoRM.php', { mode: 'old', exclude_id: excludeId })
        });

        // Bahasa dan Etnis: nilai unik terbaru dengan input manual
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
                ajax: select2Ajax(BASE_URL + 'Select2Distinct.php', { field: $select.attr('data-field') })
            });
        });

        initializeRegions($form, $modal);
        initializeDropzone(
            $form.find('.dropzone-patient'),
            $form.find('input[type="file"][name="photo"]'),
            MAX_PHOTO_BYTES,
            PHOTO_EXTENSIONS,
            notifikasiForm($form),
            'Ukuran foto maksimal 2 MB dengan format JPG, PNG, GIF, atau WEBP.'
        );
        terapkanKategoriBayi($form);
    }

    // ---------- Dropzone file (foto dan impor) ----------
    function initializeDropzone($dropzone, $input, maxBytes, extensions, $notification, pesanInvalid) {
        if (!$dropzone.length || !$input.length) {
            return;
        }
        const $text = $dropzone.find('.patient-photo-text');
        const defaultText = $dropzone.attr('data-default-text') || $text.text();

        $dropzone.off('.patientDropzone')
            .on('click.patientDropzone', function () {
                $input.trigger('click');
            })
            .on('keydown.patientDropzone', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    $input.trigger('click');
                }
            })
            .on('dragover.patientDropzone', function (event) {
                event.preventDefault();
                $dropzone.addClass('drag-over');
            })
            .on('dragleave.patientDropzone', function () {
                $dropzone.removeClass('drag-over');
            })
            .on('drop.patientDropzone', function (event) {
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

        $input.off('.patientDropzone').on('change.patientDropzone', function () {
            const file = this.files && this.files[0];
            if (!file) {
                $text.text(defaultText);
                return;
            }
            const extension = (file.name.split('.').pop() || '').toLowerCase();
            if (file.size > maxBytes || extensions.indexOf(extension) === -1) {
                this.value = '';
                $text.text(defaultText);
                tampilkanAlert($notification, pesanInvalid);
                return;
            }
            $notification.empty();
            $text.text(file.name);
        });
    }

    // ---------- Kirim form tambah/edit ----------
    function kirimForm($form, endpoint, $modal, $notification, $button, isCreate) {
        const buttonText = $button.html();
        const formData = new FormData($form[0]);

        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            url: endpoint,
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menyimpan data pasien.');
                    return;
                }
                $modal.modal('hide');
                tampilkanToastSukses(response.message);
                if (isCreate) {
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val('1');
                }
                TabelPasien();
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
    function muatFragmen(endpoint, patientId, $target, loadingText, pesanGagal, onSuccess) {
        $target.html($('<div>').addClass('text-muted').text(loadingText));
        $.ajax({
            type: 'POST',
            url: BASE_URL + endpoint,
            data: { patientId: patientId },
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

    // ---------- Hasil impor per baris ----------
    function tampilkanHasilImport(response) {
        const $container = $('#NotifikasiImport').empty();
        const summary = response.summary || { success: 0, failed: 0 };
        $container.append(
            $('<div>').addClass('alert mb-2 ' + (summary.failed > 0 ? 'alert-warning' : 'alert-success')).text(response.message || '')
        );
        const $list = $('<ul>').addClass('list-unstyled small mb-0');
        (response.results || []).forEach(function (item) {
            const success = item.status === 'success';
            $list.append(
                $('<li>').addClass(success ? 'text-success' : 'text-danger').append(
                    $('<i>').addClass('bi me-1 ' + (success ? 'bi-check-circle' : 'bi-x-circle')),
                    document.createTextNode('Baris ' + item.row + ': ' + item.message)
                )
            );
        });
        $container.append($list);
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    // ---------- Dropdown opsi dipindah ke body agar tidak terpotong ----------
    $(document).on('show.bs.dropdown', '#ViewPasien .app-table-wrap .dropdown', function () {
        const $menu = $(this).children('.dropdown-menu').first();
        if (!$menu.length || $menu.data('patientDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('patient-dropdown-menu');
        $menu.before(placeholder);
        $menu.data('patientDropdownPlaceholder', placeholder);
        $('body').append($menu);
    });
    $(document).on('hidden.bs.dropdown', '#ViewPasien .app-table-wrap .dropdown', function () {
        const $menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('patientDropdownPlaceholder');
        }).first();
        const placeholder = $menu.data('patientDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore($menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        $menu.removeData('patientDropdownPlaceholder');
    });

    // ---------- Tabel, filter, dan paging ----------
    TabelPasien();

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').trigger('focus');
    });
    $('#ProsesFilter').on('submit', function (event) {
        event.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelPasien();
    });
    $('#pasien_next_page').on('click', function () {
        const page = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(page + 1);
        TabelPasien();
    });
    $('#pasien_previous_page').on('click', function () {
        const page = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, page - 1));
        TabelPasien();
    });

    // ---------- Field form: hanya angka, kategori bayi, ibu ----------
    $(document).on('input', '#ProsesTambah .patient-numeric, #ProsesEdit .patient-numeric', function () {
        const digits = this.value.replace(/[^0-9]/g, '');
        if (digits !== this.value) {
            this.value = digits;
        }
    });
    $(document).on('input', '#ProsesTambah .patient-nik, #ProsesEdit .patient-nik', function () {
        $(this).closest('form').find('.patient-search-ihs').prop('disabled', !/^[0-9]{16}$/.test(this.value));
    });
    $(document).on('change', '#ProsesTambah .patient-is-infant, #ProsesEdit .patient-is-infant', function () {
        const $form = $(this).closest('form');
        $form.find('.patient-ihs-result').empty();
        terapkanKategoriBayi($form);
    });
    $(document).on('select2:select', '.patient-select2-mother', function (event) {
        const data = event.params && event.params.data ? event.params.data : {};
        $(this).find('option:selected').attr('data-nik', data.nik || '');
        $(this).closest('form').find('.patient-nik').val(data.nik || '').trigger('input');
    });
    $(document).on('select2:clear', '.patient-select2-mother', function () {
        $(this).closest('form').find('.patient-nik').val('').trigger('input');
    });

    // ---------- Generate No.RM ----------
    $(document).on('click', '.patient-generate-rm', function () {
        const $button = $(this);
        const $form = $button.closest('form');
        const buttonText = $button.html();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'GET',
            url: BASE_URL + 'GenerateNoRM.php',
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert(notifikasiForm($form), response.message || 'Gagal membuat No.RM.');
                    return;
                }
                $form.find('[name="noMedicalRecord"]').val(response.noMedicalRecord).trigger('focus');
                tampilkanToastSukses('No.RM berhasil dibuat.');
            },
            error: function (xhr) {
                tampilkanAlert(notifikasiForm($form), pesanErrorRequest(xhr, 'Gagal membuat No.RM.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ---------- Cari IHS dari SATUSEHAT berdasarkan NIK ----------
    $(document).on('click', '.patient-search-ihs', function () {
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
            url: BASE_URL + 'SearchPatientByNik.php',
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

                // Lebih dari satu pasien (misalnya bayi kembar): pengguna memilih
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
    $(document).on('click', '.patient-ihs-candidate', function () {
        const $form = $(this).closest('form');
        const ihs = $(this).attr('data-ihs');
        $form.find('[name="satuSehatCode"]').val(ihs);
        tampilkanAlert($form.find('.patient-ihs-result'), 'ID IHS dipilih: ' + ihs, 'alert-success');
    });

    // ---------- Tambah ----------
    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#NotifikasiTambah').empty();
        initializePatientForm($('#ProsesTambah'), $('#ModalTambah'));
        $('#noMedicalRecord').trigger('focus');
    }).on('hidden.bs.modal', function () {
        const $form = $('#ProsesTambah');
        hancurkanSelect2($form);
        $form[0].reset();
        $form.find('.patient-select2-mother, .patient-select2-old, .patient-select2-distinct').empty();
        $form.find('.patient-ihs-result').empty();
        $form.find('.dropzone-patient .patient-photo-text').text($form.find('.dropzone-patient').attr('data-default-text'));
        REGION_LEVELS.forEach(function (level) {
            resetRegionSelect(regionSelect($form, level), level, level !== 'province');
        });
        $('#NotifikasiTambah').empty();
    });
    $('#ProsesTambah').on('submit', function (event) {
        event.preventDefault();
        kirimForm($(this), BASE_URL + 'ProsesTambah.php', $('#ModalTambah'), $('#NotifikasiTambah'), $('#ButtonTambah'), true);
    });

    // ---------- Detail ----------
    $(document).on('click', '.patient-detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        muatFragmen('FormDetail.php', $(this).data('id'), $('#FormDetail'), 'Memuat detail pasien...', 'Gagal memuat detail pasien.');
    });

    // ---------- Edit ----------
    $(document).on('click', '.patient-edit', function (event) {
        event.preventDefault();
        const patientId = $(this).data('id');
        $('#NotifikasiEdit').empty();
        hancurkanSelect2($('#FormEdit'));
        $('#ModalEdit').modal('show');
        muatFragmen('FormEdit.php', patientId, $('#FormEdit'), 'Memuat formulir edit...', 'Gagal memuat formulir edit pasien.', function () {
            initializePatientForm($('#ProsesEdit'), $('#ModalEdit'));
        });
    });
    $('#ModalEdit').on('hidden.bs.modal', function () {
        hancurkanSelect2($('#FormEdit'));
        $('#FormEdit').empty();
        $('#NotifikasiEdit').empty();
    });
    $('#ProsesEdit').on('submit', function (event) {
        event.preventDefault();
        kirimForm($(this), BASE_URL + 'ProsesEdit.php', $('#ModalEdit'), $('#NotifikasiEdit'), $('#ButtonEdit'), false);
    });

    // ---------- Hapus ----------
    $(document).on('click', '.patient-delete', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ModalHapus').modal('show');
        muatFragmen('FormHapus.php', $(this).data('id'), $('#FormHapus'), 'Memuat data pasien...', 'Gagal memuat data penghapusan.');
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
                    tampilkanAlert($notification, response.message || 'Gagal menghapus data pasien.');
                    return;
                }
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelPasien();
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    // ---------- Riwayat Kunjungan ----------
    $(document).on('click', '.patient-encounter', function (event) {
        event.preventDefault();
        $('#ModalRiwayatKunjungan').modal('show');
        muatFragmen('FormRiwayatKunjungan.php', $(this).data('id'), $('#FormRiwayatKunjungan'), 'Memuat riwayat kunjungan...', 'Gagal memuat riwayat kunjungan.');
    });

    // ---------- Detail IHS (SATUSEHAT) ----------
    $(document).on('click', '.patient-ihs', function (event) {
        event.preventDefault();
        $('#ModalIhs').modal('show');
        muatFragmen('FormIhs.php', $(this).data('id'), $('#FormIhs'), 'Memuat data SATUSEHAT...', 'Gagal memuat detail IHS pasien.');
    });

    // ---------- Ekspor ----------
    $('#ModalExport').on('shown.bs.modal', function () {
        $('#patientExportCount').text('-');
        $.ajax({
            type: 'GET',
            url: BASE_URL + 'JumlahData.php',
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#patientExportCount').text(Number(response.total).toLocaleString('id-ID'));
                    $('#patientExportNotice').empty();
                } else {
                    tampilkanAlert($('#patientExportNotice'), response.message || 'Gagal memuat jumlah data.');
                }
            },
            error: function (xhr) {
                tampilkanAlert($('#patientExportNotice'), pesanErrorRequest(xhr, 'Gagal memuat jumlah data.'));
            }
        });
    });

    // ---------- Impor ----------
    $('#ModalImport').on('shown.bs.modal', function () {
        initializeDropzone(
            $('#patientImportDropzone'),
            $('#file_import'),
            MAX_IMPORT_BYTES,
            IMPORT_EXTENSIONS,
            $('#NotifikasiImport'),
            'File harus berformat .xlsx atau .xls dengan ukuran maksimal 2 MB.'
        );
    }).on('hidden.bs.modal', function () {
        $('#ProsesImport')[0].reset();
        $('#patientImportDropzone .patient-photo-text').text($('#patientImportDropzone').attr('data-default-text'));
        $('#NotifikasiImport').empty();
    });
    $('#ProsesImport').on('submit', function (event) {
        event.preventDefault();
        const $button = $('#ButtonImport');
        const buttonText = $button.html();
        const $notification = $('#NotifikasiImport');
        if (!$('#file_import')[0].files.length) {
            tampilkanAlert($notification, 'Pilih file Excel terlebih dahulu.');
            return;
        }
        $notification.empty();
        $button.prop('disabled', true).html(LOADING_HTML);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'ProsesImport.php',
            data: new FormData(this),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal mengimpor data pasien.');
                    return;
                }
                tampilkanHasilImport(response);
                if (response.summary && response.summary.success > 0) {
                    tampilkanToastSukses(response.message);
                    $('#page_filter').val('1');
                    TabelPasien();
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
});

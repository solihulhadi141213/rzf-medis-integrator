$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    const DEFAULT_PHOTO_TEXT = 'Seret foto ke sini atau klik untuk memilih (maksimal 5 MB)';
    const REGION_PLACEHOLDERS = {
        province: 'Pilih provinsi',
        city: 'Pilih kabupaten/kota',
        district: 'Pilih kecamatan',
        village: 'Pilih desa/kelurahan'
    };

    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan || 'Data tenaga medis berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    function tampilkanAlert(container, pesan, alertClass) {
        container.empty().append(
            $('<div>').addClass('alert ' + (alertClass || 'alert-danger') + ' mb-2').text(pesan || 'Terjadi kesalahan pada server.')
        );
    }

    function pesanErrorRequest(xhr, pesanDefault) {
        return xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : (xhr.status === 0 ? 'Tidak dapat menghubungi server.' : pesanDefault);
    }

    function generateMedicalPersonelCode() {
        const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        const code = [];
        const randomValues = new Uint8Array(32);

        // Check for crypto support
        if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
            // Fallback: generate pseudo-random code using Math.random if crypto not available
            while (code.length < 16) {
                const randomChar = Math.random().toString(36).substring(2, 3).toUpperCase();
                code.push(randomChar);
            }
            $('#medicalPersonelCode').val(code.join('')).trigger('focus');
            tampilkanAlert($('#NotifikasiTambah'), 'Kode dibuat menggunakan metode fallback (bukan kriptografis).');
            return;
        }

        try {
            while (code.length < 16) {
                window.crypto.getRandomValues(randomValues);
                randomValues.forEach(function (value) {
                    if (value < 248 && code.length < 16) {
                        code.push(alphabet[value % alphabet.length]);
                    }
                });
            }

            $('#medicalPersonelCode').val(code.join('')).trigger('focus');
            tampilkanToastSukses('Kode tenaga medis berhasil dibuat!');
        } catch (e) {
            tampilkanAlert($('#NotifikasiTambah'), 'Gagal membuat kode acak: ' + e.message);
        }
    }

    function TabelMedicalPersonel() {
        const target = $('#tabel_medical_personel');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: '_Page/MedicalPersonel/TabelMedicalPersonel.php',
            data: $('#ProsesFilter').serialize(),
            success: function (data) {
                const wrapper = $('<div>').html(data);
                const rows = wrapper.find('tr');
                const firstRow = rows.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                pageCount = Number.isNaN(pageCount) ? 0 : pageCount;
                currentPage = Number.isNaN(currentPage) ? 0 : currentPage;

                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rows).css('opacity', '1');
                    $('#medical_personel_page_info').text(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) {
                        $('#page_filter').val(currentPage);
                    }
                    $('#medical_personel_previous_page').prop('disabled', currentPage <= 1);
                    $('#medical_personel_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 100);
            },
            error: function (xhr) {
                target.removeClass('blur-loading').css('opacity', '1').empty().append(
                    $('<tr>').append(
                        $('<td>').attr('colspan', 7).addClass('text-center text-danger py-4')
                            .text(pesanErrorRequest(xhr, 'Gagal memuat data tenaga medis.'))
                    )
                );
            }
        });
    }

    function resetRegionSelect($select, level, disabled) {
        $select.empty().append(new Option(REGION_PLACEHOLDERS[level], ''));
        $select.prop('disabled', disabled);
    }

    function loadRegionOptions($select, level, parentId, selectedId, state) {
        if (state.requests[level]) {
            state.requests[level].abort();
        }
        resetRegionSelect($select, level, level !== 'province');

        const request = $.ajax({
            type: 'GET',
            url: '_Page/MedicalPersonel/ListWilayah.php',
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
            return response.data;
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                const $form = $select.closest('form');
                const $notification = $form.find('#NotifikasiTambah, #NotifikasiEdit').first();
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Gagal memuat daftar wilayah.'));
            }
        });
    }

    function initializeAddressRegions($form) {
        const editForm = $form.attr('id') === 'ProsesEdit';
        const suffix = editForm ? '_edit' : '';
        const $province = $form.find('#provinceId' + suffix);
        const $city = $form.find('#cityId' + suffix);
        const $district = $form.find('#districtId' + suffix);
        const $village = $form.find('#villageId' + suffix);
        const $regionFields = $form.find('.medical-personel-region-fields');
        if (!$province.length || !$city.length || !$district.length || !$village.length) {
            return;
        }

        const selected = {
            province: parseInt($regionFields.attr('data-province-id'), 10) || 0,
            city: parseInt($regionFields.attr('data-city-id'), 10) || 0,
            district: parseInt($regionFields.attr('data-district-id'), 10) || 0,
            village: parseInt($regionFields.attr('data-village-id'), 10) || 0
        };
        const state = { requests: {}, restoring: true };

        $province.off('.medicalPersonel').on('change.medicalPersonel', function () {
            if (state.restoring) {
                return;
            }
            resetRegionSelect($city, 'city', true);
            resetRegionSelect($district, 'district', true);
            resetRegionSelect($village, 'village', true);
            if (this.value) {
                loadRegionOptions($city, 'city', this.value, '', state);
            }
        });
        $city.off('.medicalPersonel').on('change.medicalPersonel', function () {
            if (state.restoring) {
                return;
            }
            resetRegionSelect($district, 'district', true);
            resetRegionSelect($village, 'village', true);
            if (this.value) {
                loadRegionOptions($district, 'district', this.value, '', state);
            }
        });
        $district.off('.medicalPersonel').on('change.medicalPersonel', function () {
            if (state.restoring) {
                return;
            }
            resetRegionSelect($village, 'village', true);
            if (this.value) {
                loadRegionOptions($village, 'village', this.value, '', state);
            }
        });

        loadRegionOptions($province, 'province', '', selected.province, state)
            .then(function () {
                if (!selected.province) {
                    return null;
                }
                return loadRegionOptions($city, 'city', selected.province, selected.city, state);
            })
            .then(function () {
                if (!selected.city) {
                    return null;
                }
                return loadRegionOptions($district, 'district', selected.city, selected.district, state);
            })
            .then(function () {
                if (!selected.district) {
                    return null;
                }
                return loadRegionOptions($village, 'village', selected.district, selected.village, state);
            })
            .always(function () {
                state.restoring = false;
            });
    }

    function initializePhotoDropzone($form) {
        const $input = $form.find('input[type="file"][name="photo"]');
        const $dropzone = $form.find('.dropzone-medical-personel');
        const $text = $form.find('[id^="medicalPersonelPhotoText"]');
        if (!$input.length || !$dropzone.length || !$text.length) {
            return;
        }

        $dropzone.off('.medicalPersonel')
            .on('click.medicalPersonel', function () {
                $input.trigger('click');
            })
            .on('keydown.medicalPersonel', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    $input.trigger('click');
                }
            })
            .on('dragover.medicalPersonel', function (event) {
                event.preventDefault();
                $dropzone.addClass('drag-over');
            })
            .on('dragleave.medicalPersonel', function () {
                $dropzone.removeClass('drag-over');
            })
            .on('drop.medicalPersonel', function (event) {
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

        $input.off('.medicalPersonel').on('change.medicalPersonel', function () {
            const file = this.files && this.files[0];
            if (!file) {
                $text.text($input.attr('id') === 'photo' ? DEFAULT_PHOTO_TEXT : 'Pilih foto pengganti (maksimal 5 MB)');
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.value = '';
                $text.text($input.attr('id') === 'photo' ? DEFAULT_PHOTO_TEXT : 'Pilih foto pengganti (maksimal 5 MB)');
                tampilkanAlert($form.find('#NotifikasiTambah, #NotifikasiEdit').first(), 'Ukuran foto maksimal 5 MB.');
                return;
            }
            $text.text(file.name);
        });
    }

    function kirimForm($form, endpoint, modalSelector, notificationSelector, buttonSelector, isCreate) {
        const $button = $(buttonSelector);
        const $modal = $(modalSelector);
        const $notification = $(notificationSelector);
        const buttonText = $button.html();
        const formData = new FormData($form[0]);

        $notification.empty();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url: endpoint,
            type: 'POST',
            data: formData,
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menyimpan data tenaga medis.');
                    return;
                }
                $modal.modal('hide');
                tampilkanToastSukses(response.message);
                if (isCreate) {
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val('1');
                }
                TabelMedicalPersonel();
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    }

    // ====================================================================
    // EVENT BLOCK
    // ====================================================================

    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const $menu = $(this).children('.dropdown-menu').first();
        if (!$menu.length || $menu.data('medicalPersonelDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('medical-personel-dropdown-menu');
        $menu.before(placeholder);
        $menu.data('medicalPersonelDropdownPlaceholder', placeholder);
        $('body').append($menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        const $menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('medicalPersonelDropdownPlaceholder');
        }).first();
        const placeholder = $menu.data('medicalPersonelDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore($menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        $menu.removeData('medicalPersonelDropdownPlaceholder');
    });

    TabelMedicalPersonel();

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').trigger('focus');
    });
    $('#ModalExport').on('shown.bs.modal', function () {
        $.ajax({
            type: 'GET',
            url: '_Page/MedicalPersonel/JumlahData.php',
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#medicalPersonelExportCount').text(response.total);
                    $('#medicalPersonelExportNotice').empty();
                } else {
                    tampilkanAlert($('#medicalPersonelExportNotice'), response.message || 'Gagal memuat jumlah data.');
                }
            },
            error: function (xhr) {
                tampilkanAlert($('#medicalPersonelExportNotice'), pesanErrorRequest(xhr, 'Gagal memuat jumlah data.'));
            }
        });
    });
    $('#ProsesFilter').on('submit', function (event) {
        event.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelMedicalPersonel();
    });
    $('#generate_medical_personel_code').on('click', generateMedicalPersonelCode);

    $(document).on('click', '#medical_personel_next_page', function () {
        const page = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(page + 1);
        TabelMedicalPersonel();
    });
    $(document).on('click', '#medical_personel_previous_page', function () {
        const page = parseInt($('#page_filter').val(), 10) || 1;
        $('#page_filter').val(Math.max(1, page - 1));
        TabelMedicalPersonel();
    });

    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#NotifikasiTambah').empty();
        initializeAddressRegions($('#ProsesTambah'));
        initializePhotoDropzone($('#ProsesTambah'));
        $('#medicalPersonelCode').trigger('focus');
    }).on('hidden.bs.modal', function () {
        const form = $('#ProsesTambah')[0];
        form.reset();
        $('#NotifikasiTambah').empty();
        $('#search_practitioner_result').empty();
        $('#medicalPersonelPhotoText').text(DEFAULT_PHOTO_TEXT);
        $('#ProsesTambah .medical-personel-region-fields select').each(function () {
            const level = this.id === 'provinceId' ? 'province' : this.id === 'cityId' ? 'city' : this.id === 'districtId' ? 'district' : 'village';
            resetRegionSelect($(this), level, level !== 'province');
        });
    });

    $(document).on('submit', '#ProsesTambah', function (event) {
        event.preventDefault();
        kirimForm($(this), '_Page/MedicalPersonel/ProsesTambah.php', '#ModalTambah', '#NotifikasiTambah', '#ButtonTambah', true);
    });

    $(document).on('click', '.medical-personel-detail', function (event) {
        event.preventDefault();
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('<div class="text-muted">Memuat detail tenaga medis...</div>');
        $.ajax({
            type: 'POST',
            url: '_Page/MedicalPersonel/FormDetail.php',
            data: { medicalPersonelId: $(this).data('id') },
            success: function (html) {
                $('#FormDetail').html(html);
            },
            error: function (xhr) {
                tampilkanAlert($('#FormDetail'), pesanErrorRequest(xhr, 'Gagal memuat detail tenaga medis.'));
            }
        });
    });

    $('#ModalEdit').on('hidden.bs.modal', function () {
        $('#FormEdit').empty();
        $('#NotifikasiEdit').empty();
    }).on('shown.bs.modal', function () {
        $('#NotifikasiEdit').empty();
        initializeAddressRegions($('#ProsesEdit'));
        initializePhotoDropzone($('#ProsesEdit'));
    });
    $(document).on('click', '.medical-personel-edit', function (event) {
        event.preventDefault();
        $('#NotifikasiEdit').empty();
        $('#ModalEdit').modal('show');
        $('#FormEdit').html('<div class="text-muted">Memuat formulir edit...</div>');
        $.ajax({
            type: 'POST',
            url: '_Page/MedicalPersonel/FormEdit.php',
            data: { medicalPersonelId: $(this).data('id') },
            success: function (html) {
                $('#FormEdit').html(html);
                initializeAddressRegions($('#ProsesEdit'));
                initializePhotoDropzone($('#ProsesEdit'));
                $('#medicalPersonelCode_edit').trigger('focus');
            },
            error: function (xhr) {
                tampilkanAlert($('#FormEdit'), pesanErrorRequest(xhr, 'Gagal memuat formulir edit tenaga medis.'));
            }
        });
    });
    $(document).on('submit', '#ProsesEdit', function (event) {
        event.preventDefault();
        kirimForm($(this), '_Page/MedicalPersonel/ProsesEdit.php', '#ModalEdit', '#NotifikasiEdit', '#ButtonEdit', false);
    });

    $('#ModalHapus').on('hidden.bs.modal', function () {
        $('#FormHapus').empty();
        $('#NotifikasiHapus').empty();
    });
    $(document).on('click', '.medical-personel-delete', function (event) {
        event.preventDefault();
        $('#NotifikasiHapus').empty();
        $('#ModalHapus').modal('show');
        $('#FormHapus').html('<div class="text-muted">Memuat data tenaga medis...</div>');
        $.ajax({
            type: 'POST',
            url: '_Page/MedicalPersonel/FormHapus.php',
            data: { medicalPersonelId: $(this).data('id') },
            success: function (html) {
                $('#FormHapus').html(html);
            },
            error: function (xhr) {
                tampilkanAlert($('#FormHapus'), pesanErrorRequest(xhr, 'Gagal memuat data penghapusan.'));
            }
        });
    });
    $(document).on('submit', '#ProsesHapus', function (event) {
        event.preventDefault();
        const $button = $('#ButtonHapus');
        const buttonText = $button.html();
        const $notification = $('#NotifikasiHapus');
        $notification.empty();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            type: 'POST',
            url: '_Page/MedicalPersonel/ProsesHapus.php',
            data: new FormData(this),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.status !== 'success') {
                    tampilkanAlert($notification, response.message || 'Gagal menghapus tenaga medis.');
                    return;
                }
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelMedicalPersonel();
            },
            error: function (xhr) {
                tampilkanAlert($notification, pesanErrorRequest(xhr, 'Terjadi kesalahan pada server.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });

    $(document).on('click', '.medical-personel-search-practitioner', function () {
        const $button = $(this);
        const $form = $('#' + $button.data('form'));
        const $result = $form.find('[id^="search_practitioner_result"]');
        const nik = ($form.find('[name="nik"]').val() || '').trim();
        const csrfToken = $form.find('[name="csrf_token"]').val();
        if (!/^[0-9]{16}$/.test(nik)) {
            tampilkanAlert($result, 'Masukkan NIK yang terdiri dari 16 digit.');
            return;
        }

        const buttonText = $button.html();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Mencari...');
        $result.empty();
        $.ajax({
            type: 'POST',
            url: '_Page/MedicalPersonel/SearchPractitionerByNIK.php',
            dataType: 'json',
            data: { nik: nik, csrf_token: csrfToken },
            success: function (response) {
                if (response.status !== 'success' || !response.id_practitioner) {
                    tampilkanAlert($result, response.message || 'ID Practitioner tidak ditemukan.');
                    return;
                }
                $form.find('[name="id_practitioner"]').val(response.id_practitioner);
                $result.removeClass('alert alert-danger').addClass('text-success').text('ID Practitioner ditemukan.');
            },
            error: function (xhr) {
                tampilkanAlert($result, pesanErrorRequest(xhr, 'Gagal mencari data Practitioner.'));
            },
            complete: function () {
                $button.prop('disabled', false).html(buttonText);
            }
        });
    });
});

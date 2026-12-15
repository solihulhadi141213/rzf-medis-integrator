$(document).ready(function () {
    // ---------- State halaman ----------
    const wilayahState = {
        level: 'province',
        provinceId: 0,
        provinceName: '',
        cityId: 0,
        cityName: '',
        districtId: 0,
        districtName: '',
        page: 1
    };

    // ---------- Toast ----------
    function tampilkanToastWilayah(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan || 'Data wilayah berhasil diproses.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    // ---------- Muat tabel ----------
    function tabelWilayah() {
        const target = $('#tabel_wilayah');
        let parentId = 0;
        if (wilayahState.level === 'city') {
            parentId = wilayahState.provinceId;
        } else if (wilayahState.level === 'district') {
            parentId = wilayahState.cityId;
        } else if (wilayahState.level === 'village') {
            parentId = wilayahState.districtId;
        }

        target.addClass('blur-loading');
        $.ajax({
            url: '_Page/Wilayah/TabelWilayah.php',
            type: 'GET',
            data: {
                level: wilayahState.level,
                parent_id: parentId,
                page: wilayahState.page
            },
            success: function (data) {
                const wrapper = $('<div>').html(data);
                const rowHtml = wrapper.find('tr');
                const firstRow = rowHtml.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                pageCount = isNaN(pageCount) ? 0 : pageCount;
                currentPage = isNaN(currentPage) ? 0 : currentPage;

                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rowHtml).css('opacity', '1');
                    wilayahState.page = currentPage || 1;
                    $('#wilayah_page_info').text(currentPage + ' / ' + pageCount);
                    $('#wilayah_previous_page').prop('disabled', currentPage <= 1);
                    $('#wilayah_next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 150);
            },
            error: function () {
                target.removeClass('blur-loading').html(
                    $('<tr>').append($('<td>').attr('colspan', 4).addClass('text-center text-danger py-4').text('Gagal memuat data wilayah.'))
                );
            }
        });
    }

    // ---------- Navigasi tingkat ----------
    function wilayahSetTabs() {
        const provinceTab = $('[data-tab-level="province"]');
        const cityTab = $('[data-tab-level="city"]');
        const districtTab = $('[data-tab-level="district"]');
        const villageTab = $('[data-tab-level="village"]');

        cityTab.toggleClass('d-none', wilayahState.provinceId < 1);
        districtTab.toggleClass('d-none', wilayahState.cityId < 1);
        villageTab.toggleClass('d-none', wilayahState.districtId < 1);
        $('#wilayahTabs .nav-link').removeClass('active').attr('aria-selected', 'false').prop('disabled', false);
        $('#wilayahTabs .nav-link[data-level="' + wilayahState.level + '"]').addClass('active').attr('aria-selected', 'true');

        const labels = {
            province: 'Provinsi',
            city: 'Kabupaten/Kota',
            district: 'Kecamatan',
            village: 'Desa/Kelurahan'
        };
        $('#wilayah_table_title').text('Data ' + labels[wilayahState.level]);

        let context = '';
        if (wilayahState.level === 'city') {
            context = 'Provinsi: ' + wilayahState.provinceName;
        } else if (wilayahState.level === 'district') {
            context = wilayahState.provinceName + ' / ' + wilayahState.cityName;
        } else if (wilayahState.level === 'village') {
            context = wilayahState.provinceName + ' / ' + wilayahState.cityName + ' / ' + wilayahState.districtName;
        }
        $('#wilayah_context').text(context);
        $('#wilayah_add_button').html('<i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah ' + labels[wilayahState.level]);
    }

    function wilayahChangeLevel(level) {
        if (level === 'province') {
            wilayahState.level = 'province';
            wilayahState.cityId = 0;
            wilayahState.cityName = '';
            wilayahState.districtId = 0;
            wilayahState.districtName = '';
        } else if (level === 'city' && wilayahState.provinceId > 0) {
            wilayahState.level = 'city';
            wilayahState.districtId = 0;
            wilayahState.districtName = '';
        } else if (level === 'district' && wilayahState.cityId > 0) {
            wilayahState.level = 'district';
        } else if (level === 'village' && wilayahState.districtId > 0) {
            wilayahState.level = 'village';
        } else {
            return;
        }
        wilayahState.page = 1;
        wilayahSetTabs();
        tabelWilayah();
    }

    // ---------- Dropdown menu ----------
    $(document).on('show.bs.dropdown', '.wilayah-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('wilayahDropdownPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('wilayah-dropdown-menu');
        menu.before(placeholder);
        menu.data('wilayahDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.wilayah-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('wilayahDropdownPlaceholder');
        }).first();
        const placeholder = menu.data('wilayahDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('wilayahDropdownPlaceholder');
    });

    // ---------- Tabs dan paging ----------
    $(document).on('click', '#wilayahTabs .nav-link', function () {
        wilayahChangeLevel($(this).attr('data-level'));
    });

    $('#wilayah_previous_page').on('click', function () {
        if (wilayahState.page > 1) {
            wilayahState.page -= 1;
            tabelWilayah();
        }
    });

    $('#wilayah_next_page').on('click', function () {
        wilayahState.page += 1;
        tabelWilayah();
    });

    // ---------- Buka tingkat turunan ----------
    $(document).on('click', '.wilayah-open-child', function () {
        const level = $(this).attr('data-level');
        const id = parseInt($(this).attr('data-id'), 10);
        const name = $(this).attr('data-name');
        if (level === 'province') {
            wilayahState.provinceId = id;
            wilayahState.provinceName = name;
            wilayahState.cityId = 0;
            wilayahState.cityName = '';
            wilayahState.districtId = 0;
            wilayahState.districtName = '';
            wilayahChangeLevel('city');
        } else if (level === 'city') {
            wilayahState.cityId = id;
            wilayahState.cityName = name;
            wilayahState.districtId = 0;
            wilayahState.districtName = '';
            wilayahChangeLevel('district');
        } else if (level === 'district') {
            wilayahState.districtId = id;
            wilayahState.districtName = name;
            wilayahChangeLevel('village');
        }
    });

    // ---------- Tambah ----------
    $('#wilayah_add_button').on('click', function () {
        let parentId = 0;
        if (wilayahState.level === 'city') parentId = wilayahState.provinceId;
        if (wilayahState.level === 'district') parentId = wilayahState.cityId;
        if (wilayahState.level === 'village') parentId = wilayahState.districtId;

        $('#wilayah_add_submit').prop('disabled', true);
        $('#wilayah_add_form_container').html('<div class="text-center text-muted py-3">Memuat formulir...</div>');
        $.ajax({
            url: '_Page/Wilayah/FormTambahWilayah.php',
            type: 'GET',
            data: { level: wilayahState.level, parent_id: parentId },
            success: function (data) {
                $('#wilayah_add_form_container').html(data);
                $('#wilayah_add_submit').prop('disabled', false);
            },
            error: function () {
                $('#wilayah_add_form_container').html('<div class="alert alert-danger mb-0">Formulir tambah tidak dapat dimuat.</div>');
            }
        });
    });

    $(document).on('submit', '#ProsesTambahWilayah', function (event) {
        event.preventDefault();
        const form = $(this);
        const button = $('#wilayah_add_submit');
        const notification = $('#NotifikasiTambahWilayah');
        const original = button.html();
        notification.removeClass('d-block').addClass('d-none').html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
        $.ajax({
            url: '_Page/Wilayah/ProsesSimpanWilayah.php',
            type: 'POST',
            data: form.serialize() + '&mode=create',
            dataType: 'json',
            success: function (response) {
                button.prop('disabled', false).html(original);
                if (response.status === 'success') {
                    $('#ModalTambahWilayah').modal('hide');
                    tampilkanToastWilayah(response.message);
                    wilayahState.page = 1;
                    tabelWilayah();
                } else {
                    notification.removeClass('d-none').addClass('alert-danger').text(response.message);
                }
            },
            error: function () {
                button.prop('disabled', false).html(original);
                notification.removeClass('d-none').addClass('alert-danger').text('The server could not process the request.');
            }
        });
    });

    // ---------- Edit ----------
    $(document).on('click', '.wilayah-edit', function () {
        const level = $(this).attr('data-level');
        const id = parseInt($(this).attr('data-id'), 10);
        $('#wilayah_edit_submit').prop('disabled', true);
        $('#wilayah_edit_form_container').html('<div class="text-center text-muted py-3">Memuat formulir...</div>');
        $('#ModalEditWilayah').modal('show');
        $.ajax({
            url: '_Page/Wilayah/FormEditWilayah.php',
            type: 'GET',
            data: { level: level, id: id },
            success: function (data) {
                $('#wilayah_edit_form_container').html(data);
                $('#wilayah_edit_submit').prop('disabled', false);
            },
            error: function () {
                $('#wilayah_edit_form_container').html('<div class="alert alert-danger mb-0">Formulir edit tidak dapat dimuat.</div>');
            }
        });
    });

    $(document).on('submit', '#ProsesEditWilayah', function (event) {
        event.preventDefault();
        const form = $(this);
        const button = $('#wilayah_edit_submit');
        const notification = $('#NotifikasiEditWilayah');
        const original = button.html();
        notification.removeClass('d-block').addClass('d-none').html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
        $.ajax({
            url: '_Page/Wilayah/ProsesSimpanWilayah.php',
            type: 'POST',
            data: form.serialize() + '&mode=edit',
            dataType: 'json',
            success: function (response) {
                button.prop('disabled', false).html(original);
                if (response.status === 'success') {
                    $('#ModalEditWilayah').modal('hide');
                    tampilkanToastWilayah(response.message);
                    tabelWilayah();
                } else {
                    notification.removeClass('d-none').addClass('alert-danger').text(response.message);
                }
            },
            error: function () {
                button.prop('disabled', false).html(original);
                notification.removeClass('d-none').addClass('alert-danger').text('The server could not process the request.');
            }
        });
    });

    // ---------- Detail ----------
    $(document).on('click', '.wilayah-detail', function () {
        const level = $(this).attr('data-level');
        const id = parseInt($(this).attr('data-id'), 10);
        $('#wilayah_detail_body').html('<div class="text-center text-muted py-3">Memuat detail...</div>');
        $('#ModalDetailWilayah').modal('show');
        $.ajax({
            url: '_Page/Wilayah/ProsesDetailWilayah.php',
            type: 'GET',
            data: { level: level, id: id },
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    $('#wilayah_detail_body').html($('<div>').addClass('alert alert-danger mb-0').text(response.message));
                    return;
                }
                const list = $('<dl>').addClass('row mb-0');
                $.each(response.data, function (index, item) {
                    const label = item.label + (item.id ? ' (ID ' + item.id + ')' : '');
                    list.append($('<dt>').addClass('col-sm-4').text(label));
                    list.append($('<dd>').addClass('col-sm-8').text(item.name + (item.bps ? ' - ' + item.bps : '')));
                });
                $('#wilayah_detail_body').html(list);
            },
            error: function () {
                $('#wilayah_detail_body').html('<div class="alert alert-danger mb-0">Detail wilayah tidak dapat dimuat.</div>');
            }
        });
    });

    // ---------- Hapus ----------
    $(document).on('click', '.wilayah-delete', function () {
        const level = $(this).attr('data-level');
        const id = parseInt($(this).attr('data-id'), 10);
        $('#wilayah_delete_level').val(level);
        $('#wilayah_delete_id').val(id);
        $('#wilayah_delete_submit').prop('disabled', true);
        $('#wilayah_delete_detail').html('<div class="text-center text-muted">Memuat pratinjau...</div>');
        $('#ModalHapusWilayah').modal('show');
        $.ajax({
            url: '_Page/Wilayah/ProsesDetailWilayah.php',
            type: 'GET',
            data: { level: level, id: id },
            dataType: 'json',
            success: function (response) {
                if (response.status !== 'success') {
                    $('#wilayah_delete_detail').html($('<div>').addClass('alert alert-danger mb-0').text(response.message));
                    return;
                }
                const last = response.data[response.data.length - 1];
                $('#wilayah_delete_detail').html($('<div>').addClass('alert alert-light border mb-0').text(last.name + (last.bps ? ' (' + last.bps + ')' : '')));
                $('#wilayah_delete_submit').prop('disabled', false);
            },
            error: function () {
                $('#wilayah_delete_detail').html('<div class="alert alert-danger mb-0">Pratinjau hapus tidak dapat dimuat.</div>');
            }
        });
    });

    $(document).on('submit', '#FormHapusWilayah', function (event) {
        event.preventDefault();
        const button = $('#wilayah_delete_submit');
        const errorBox = $('#wilayah_delete_error');
        const original = button.html();
        errorBox.addClass('d-none').text('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
        $.ajax({
            url: '_Page/Wilayah/ProsesHapusWilayah.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                button.prop('disabled', false).html(original);
                if (response.status === 'success') {
                    $('#ModalHapusWilayah').modal('hide');
                    tampilkanToastWilayah(response.message);
                    wilayahState.page = 1;
                    tabelWilayah();
                } else {
                    errorBox.removeClass('d-none').text(response.message);
                }
            },
            error: function () {
                button.prop('disabled', false).html(original);
                errorBox.removeClass('d-none').text('The server could not process the request.');
            }
        });
    });

    // ---------- Pencarian global ----------
    $('#ModalCariWilayah').on('shown.bs.modal', function () {
        $('#wilayah_search_keyword').trigger('focus');
    });

    $('#FormCariWilayah').on('submit', function (event) {
        event.preventDefault();
        const button = $('#wilayah_search_button');
        const original = button.html();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Cari...');
        $('#wilayah_search_results').html('<div class="text-muted">Mencari wilayah...</div>');
        $.ajax({
            url: '_Page/Wilayah/ProsesCariWilayah.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (response) {
                button.prop('disabled', false).html(original);
                if (response.status !== 'success') {
                    $('#wilayah_search_results').html($('<div>').addClass('alert alert-danger mb-0').text(response.message));
                    return;
                }
                if (!response.data.length) {
                    $('#wilayah_search_results').html('<div class="text-muted">Tidak ada wilayah yang cocok.</div>');
                    return;
                }
                const list = $('<div>').addClass('list-group');
                $.each(response.data, function (index, item) {
                    const row = $('<div>').addClass('list-group-item d-flex justify-content-between align-items-center');
                    const text = $('<div>');
                    text.append($('<strong>').text(item.label + ': '));
                    text.append(document.createTextNode(item.name + (item.bps ? ' (' + item.bps + ')' : '')));
                    const actions = $('<div>').addClass('dropdown');
                    const toggle = $('<button>').attr({ type: 'button', class: 'btn btn-sm btn-light', 'data-bs-toggle': 'dropdown', 'aria-expanded': 'false' }).append($('<i>').addClass('bi bi-three-dots-vertical'));
                    const menu = $('<ul>').addClass('dropdown-menu dropdown-menu-end');
                    menu.append($('<li>').append($('<button>').attr({ type: 'button', class: 'dropdown-item wilayah-detail', 'data-level': item.level, 'data-id': item.id }).text('Detail')));
                    if (item.can_edit) menu.append($('<li>').append($('<button>').attr({ type: 'button', class: 'dropdown-item wilayah-edit', 'data-level': item.level, 'data-id': item.id }).text('Edit')));
                    if (item.can_delete) menu.append($('<li>').append($('<button>').attr({ type: 'button', class: 'dropdown-item wilayah-delete', 'data-level': item.level, 'data-id': item.id }).text('Hapus')));
                    actions.append(toggle).append(menu);
                    list.append(row.append(text).append(actions));
                });
                $('#wilayah_search_results').html(list);
            },
            error: function (xhr) {
                button.prop('disabled', false).html(original);
                const message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Pencarian wilayah gagal dijalankan.';
                $('#wilayah_search_results').html($('<div>').addClass('alert alert-danger mb-0').text(message));
            }
        });
    });

    // ---------- Export ----------
    $('#ModalExportWilayah').on('show.bs.modal', function () {
        $('#wilayah_export_count').text('Menghitung...');
        $('#wilayah_export_error').addClass('d-none').text('');
        $.ajax({
            url: '_Page/Wilayah/InfoExportWilayah.php',
            type: 'GET',
            dataType: 'json',
            success: function (response) {
                if (response.status === 'success') {
                    $('#wilayah_export_count').text(response.count);
                } else {
                    $('#wilayah_export_error').removeClass('d-none').text(response.message);
                }
            },
            error: function () {
                $('#wilayah_export_error').removeClass('d-none').text('Jumlah data export tidak dapat dihitung.');
            }
        });
    });

    // ---------- Dropzone import ----------
    $(document).on('click', '.wilayah-dropzone', function () {
        const inputId = $(this).attr('data-wilayah-dropzone');
        $('#' + inputId).trigger('click');
    });

    $(document).on('keydown', '.wilayah-dropzone', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            $(this).trigger('click');
        }
    });

    $(document).on('dragover', '.wilayah-dropzone', function (event) {
        event.preventDefault();
        $(this).addClass('drag-over');
    });

    $(document).on('dragleave', '.wilayah-dropzone', function () {
        $(this).removeClass('drag-over');
    });

    $(document).on('drop', '.wilayah-dropzone', function (event) {
        event.preventDefault();
        $(this).removeClass('drag-over');
        const input = $('#' + $(this).attr('data-wilayah-dropzone')).get(0);
        if (event.originalEvent.dataTransfer.files.length) {
            input.files = event.originalEvent.dataTransfer.files;
            $('#wilayah_import_filename').text(event.originalEvent.dataTransfer.files[0].name);
        }
    });

    $('#wilayah_import_file').on('change', function () {
        $('#wilayah_import_filename').text(this.files.length ? this.files[0].name : 'Belum ada file dipilih');
    });

    $(document).on('submit', '#FormImportWilayah', function (event) {
        event.preventDefault();
        const button = $('#wilayah_import_submit');
        const original = button.html();
        const errorBox = $('#wilayah_import_error');
        const resultsBox = $('#wilayah_import_results');
        errorBox.addClass('d-none').text('');
        resultsBox.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Loading...');
        $.ajax({
            url: '_Page/Wilayah/ProsesImportWilayah.php',
            type: 'POST',
            data: new FormData(this),
            dataType: 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(original);
                if (response.status !== 'success') {
                    errorBox.removeClass('d-none').text(response.message);
                    return;
                }
                const alert = $('<div>').addClass('alert alert-info').text(response.message);
                const tableWrap = $('<div>').addClass('table-responsive wilayah-import-results');
                const table = $('<table>').addClass('table table-sm mb-0');
                table.append($('<thead>').append($('<tr>').append($('<th>').text('Baris')).append($('<th>').text('Status')).append($('<th>').text('Keterangan'))));
                const tbody = $('<tbody>');
                $.each(response.results || [], function (index, item) {
                    tbody.append(
                        $('<tr>').append(
                            $('<td>').text(item.row),
                            $('<td>').text(item.status === 'success' ? 'Berhasil' : 'Gagal'),
                            $('<td>').text(item.message)
                        )
                    );
                });
                table.append(tbody);
                resultsBox.append(alert).append(tableWrap.append(table));
                tabelWilayah();
            },
            error: function () {
                button.prop('disabled', false).html(original);
                errorBox.removeClass('d-none').text('The server could not process the import.');
            }
        });
    });

    // ---------- Inisialisasi ----------
    wilayahSetTabs();
    tabelWilayah();
});

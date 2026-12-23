$(document).ready(function () {
    // ---------- Token, notifikasi, dan pemformatan data ----------
    function tokenCsrf() {
        return String($('#account_csrf').val() || '');
    }

    function toastSukses(pesan) {
        const elemen = document.getElementById('toastSuccess');
        if (!elemen || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $('#toastMessage').text(pesan);
        window.bootstrap.Toast.getOrCreateInstance(elemen, { delay: 2500 }).show();
    }

    function modal(id) {
        return bootstrap.Modal.getOrCreateInstance(document.getElementById(id));
    }

    function tampilkanError(form, target, response) {
        const pesan = [];
        form.find('.is-invalid').removeClass('is-invalid');
        if (response.errors) {
            Object.keys(response.errors).forEach(function (field) {
                form.find(':input[name="' + field + '"], :input[name="' + field + '[]"]').addClass('is-invalid');
                pesan.push(response.errors[field]);
            });
        }
        $(target).removeClass('d-none').text(pesan.length ? pesan.join(' ') : (response.message || 'The request could not be completed.'));
    }

    function buatAksi(id, izin, akunSaatIni) {
        const aksi = [];
        if (izin.detail) {
            aksi.push(['Detail', 'account-detail', 'bi-eye']);
        }
        if (izin.update) {
            aksi.push(['Edit', 'account-edit', 'bi-pencil-square']);
        }
        if (izin.permission) {
            aksi.push(['Izin Akun', 'account-permission', 'bi-shield-lock']);
        }
        if (izin.delete) {
            aksi.push(['Hapus', 'account-delete', 'bi-trash']);
        }
        if (aksi.length === 0) {
            return $('<td class="text-center">').text('-');
        }

        const daftar = $('<ul class="dropdown-menu dropdown-menu-end">');
        aksi.forEach(function (item) {
            const button = $('<button type="button" class="dropdown-item">')
                .addClass(item[1]).attr('data-id', id)
                .append($('<i class="bi me-2" aria-hidden="true">').addClass(item[2]))
                .append(document.createTextNode(item[0]));
            if (item[1] === 'account-delete' && Number(id) === Number(akunSaatIni)) {
                button.prop('disabled', true).attr('title', 'Akun yang sedang digunakan tidak dapat dihapus.');
            }
            daftar.append($('<li>').append(button));
        });
        const toggle = $('<button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi akun">')
            .append('<i class="bi bi-three-dots-vertical" aria-hidden="true"></i>');
        return $('<td class="text-center">').append($('<div class="dropdown">').append(toggle, daftar));
    }

    // ---------- Isi pilihan level akses pada filter ----------
    function renderLevelFilter(levels) {
        const select = $('#account_level_filter');
        const selected = select.val() || '';
        select.empty().append(new Option('Semua level', ''));
        (levels || []).forEach(function (level) {
            select.append(new Option(level.level_name, level.id_account_level, false, String(level.id_account_level) === selected));
        });
        if (selected && !levels.some(function (level) { return String(level.id_account_level) === selected; })) {
            select.val('');
        }
    }

    // ---------- Render tabel dan paginasi ----------
    function renderTabel(data) {
        const body = $('#tabel_account').empty();
        const rows = Array.isArray(data.rows) ? data.rows : [];
        const permissions = data.permissions || {};
        if (rows.length === 0) {
            body.append($('<tr>').attr({ 'data-page': data.page, 'data-page-count': data.page_count })
                .append($('<td colspan="8" class="text-center text-muted py-4">').text('Akun tidak ditemukan.')));
        }

        rows.forEach(function (account, index) {
            const row = $('<tr>');
            if (index === 0) {
                row.attr({ 'data-page': data.page, 'data-page-count': data.page_count });
            }
            $('<td class="text-center">').text(((Number(data.page) - 1) * Number(data.limit)) + index + 1).appendTo(row);
            // Kolom foto profil akun.
            $('<td class="text-center">').append(
                $('<img class="account-table-photo rounded-circle object-fit-cover" alt="">')
                    .attr('alt', 'Foto profil ' + (account.name || ''))
                    .attr('src', account.photo_url || 'Storage/Img/Account/No-Image.png')
                    .on('error', function () { $(this).off('error').attr('src', 'Storage/Img/Account/No-Image.png'); })
            ).appendTo(row);
            // Nama akun dapat diklik untuk membuka detail bila pengguna memiliki izin.
            const nameCell = $('<td>').appendTo(row);
            if (permissions.detail) {
                $('<button type="button" class="btn btn-link p-0 text-start text-decoration-none account-detail">')
                    .attr('data-id', account.accountId)
                    .text(account.name || '')
                    .appendTo(nameCell);
            } else {
                nameCell.text(account.name || '');
            }
            $('<td>').text(account.email || '').appendTo(row);
            $('<td>').text(account.phone || '-').appendTo(row);
            $('<td>').text(account.level_name || 'Tanpa level').appendTo(row);
            $('<td class="text-center">').append(
                $('<span class="badge">').addClass(Number(account.status) === 1 ? 'text-bg-success' : 'text-bg-secondary')
                    .text(Number(account.status) === 1 ? 'Aktif' : 'Nonaktif')
            ).appendTo(row);
            row.append(buatAksi(account.accountId, permissions, data.current_account_id));
            body.append(row);
        });

        const page = Number(data.page) || 1;
        const pageCount = Number(data.page_count) || 0;
        $('#account_page_info').text(page + ' / ' + pageCount + ' (' + (Number(data.total) || 0) + ' akun)');
        $('#account_filter_page').val(page);
        $('#account_previous_page').prop('disabled', page <= 1);
        $('#account_next_page').prop('disabled', pageCount === 0 || page >= pageCount);
        renderLevelFilter(data.levels || []);
    }

    function muatTabel() {
        const target = $('#tabel_account').addClass('blur-loading');
        $.ajax({
            type: 'POST',
            url: '_Page/Account/TabelAccount.php',
            dataType: 'json',
            data: $('#FormFilterAccount').serialize()
        }).done(function (response) {
            if (response.status !== 'success') {
                target.html($('<tr>').append($('<td colspan="8" class="text-center text-danger py-4">').text(response.message || 'Data akun gagal dimuat.')));
                return;
            }
            target.css('opacity', 0);
            setTimeout(function () {
                renderTabel(response.data);
                target.css('opacity', 1);
            }, 100);
        }).fail(function () {
            target.html('<tr><td colspan="8" class="text-center text-danger py-4">Data akun gagal dimuat.</td></tr>');
        }).always(function () {
            setTimeout(function () { target.removeClass('blur-loading'); }, 160);
        });
    }

    // ---------- Render informasi akun dan daftar fitur berkelompok ----------
    function kelompokkan(list) {
        const groups = new Map();
        (list || []).forEach(function (feature) {
            const category = String(feature.feature_category || 'Lainnya');
            if (!groups.has(category)) {
                groups.set(category, []);
            }
            groups.get(category).push(feature);
        });
        return groups;
    }

    function renderFeatureLists(data) {
        const container = $('<div class="account-detail-feature-lists">');
        const features = Array.isArray(data.service_features) ? data.service_features : [];
        const groups = kelompokkan(features);
        $('<h3 class="h6 mb-2">').text('Daftar service feature (' + features.length + ')').appendTo(container);
        if (groups.size === 0) {
            $('<p class="text-muted mb-0">').text('Tidak ada service feature.').appendTo(container);
            return container;
        }

        groups.forEach(function (items, category) {
            const list = $('<ul class="list-group mb-2">');
            $('<li class="list-group-item list-group-item-light fw-semibold">').text(category).appendTo(list);
            items.forEach(function (feature) {
                const item = $('<li class="list-group-item d-flex align-items-start gap-2">');
                const terdaftar = Number(feature.is_selected) === 1;
                $('<i class="bi mt-1" aria-hidden="true">')
                    .addClass(terdaftar ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted')
                    .appendTo(item);
                const detail = $('<span>').append($('<strong>').text(feature.feature_name || ''));
                if (feature.feature_description) {
                    detail.append($('<small class="d-block text-muted">').text(feature.feature_description));
                }
                item.append(detail).appendTo(list);
            });
            container.append(list);
        });
        return container;
    }

    function renderRincian(account, includePhoto) {
        const wrapper = $('<div>');
        if (includePhoto) {
            $('<img class="account-detail-photo rounded-circle object-fit-cover d-block mx-auto mb-3" alt="Foto profil akun">')
                .attr('src', account.photo_url || 'Storage/Img/Account/No-Image.png')
                .on('error', function () { $(this).attr('src', 'Storage/Img/Account/No-Image.png'); })
                .appendTo(wrapper);
        }
        const table = $('<table class="table table-sm table-borderless mb-0"><tbody></tbody></table>');
        const details = [
            ['ID', account.accountId], ['Nama', account.name], ['Email', account.email],
            ['Nomor kontak', account.phone || '-'], ['Level akses', account.level_name || 'Tanpa level'],
            ['Status', Number(account.status) === 1 ? 'Aktif' : 'Nonaktif'],
            ['Dibuat', account.createdDate || '-'], ['Diperbarui', account.updatedDate || '-']
        ];
        details.forEach(function (detail) {
            const row = $('<tr>');
            $('<th scope="row" class="text-nowrap pe-3">').text(detail[0]).appendTo(row);
            $('<td class="text-break">').text(detail[1] == null || detail[1] === '' ? '-' : detail[1]).appendTo(row);
            table.find('tbody').append(row);
        });
        wrapper.append(table);
        if (includePhoto) {
            wrapper.append(renderFeatureLists(account));
        }
        return wrapper;
    }

    function requestDetail(id, action) {
        return $.ajax({
            type: 'POST', url: '_Page/Account/ProsesDetailAccount.php', dataType: 'json',
            data: { accountId: id, action: action, csrf_token: tokenCsrf() }
        });
    }

    // ---------- Sinkronkan checklist fitur global dan kategori ----------
    function sinkronkanChecklist(form) {
        const boxes = form.find('.account-permission-checkbox');
        form.find('.account-permission-category-all').each(function () {
            const members = boxes.filter('[data-category="' + $(this).data('category') + '"]');
            $(this).prop('checked', members.length > 0 && members.filter(':checked').length === members.length);
        });
        form.find('.account-permission-check-all').prop('checked', boxes.length > 0 && boxes.filter(':checked').length === boxes.length);
    }

    $(document).on('change', '.account-permission-check-all', function () {
        const form = $(this).closest('form');
        form.find('.account-permission-checkbox').prop('checked', this.checked);
        sinkronkanChecklist(form);
    });
    $(document).on('change', '.account-permission-category-all', function () {
        const form = $(this).closest('form');
        form.find('.account-permission-checkbox[data-category="' + $(this).data('category') + '"]').prop('checked', this.checked);
        sinkronkanChecklist(form);
    });
    $(document).on('change', '.account-permission-checkbox', function () {
        sinkronkanChecklist($(this).closest('form'));
    });

    // ---------- Interaksi filter dan paging ----------
    muatTabel();
    $('#FormFilterAccount').on('submit', function (event) {
        event.preventDefault();
        $('#account_filter_page').val('1');
        modal('ModalFilterAccount').hide();
        muatTabel();
    });
    $('#account_reset_filter').on('click', function () {
        $('#FormFilterAccount')[0].reset();
        $('#account_filter_page').val('1');
        modal('ModalFilterAccount').hide();
        muatTabel();
    });
    $('#account_previous_page').on('click', function () {
        $('#account_filter_page').val(Math.max(1, (parseInt($('#account_filter_page').val(), 10) || 1) - 1));
        muatTabel();
    });
    $('#account_next_page').on('click', function () {
        $('#account_filter_page').val((parseInt($('#account_filter_page').val(), 10) || 1) + 1);
        muatTabel();
    });

    // ---------- Form tambah akun ----------
    $('#ModalTambahAccount').on('show.bs.modal', function () {
        $('#FormAddAccountContainer').html('<div class="text-center text-muted">Memuat formulir...</div>');
        $('#account_add_button').prop('disabled', true);
        $.post('_Page/Account/FormAddAccount.php', { csrf_token: tokenCsrf() }).done(function (html) {
            $('#FormAddAccountContainer').html(html);
            $('#account_add_button').prop('disabled', !$('#FormAddAccount').length);
            $('#add_account_name').trigger('focus');
        }).fail(function () {
            $('#FormAddAccountContainer').html('<div class="alert alert-danger">Form tambah gagal dimuat.</div>');
        });
    });
    $(document).on('change', '.account-show-password', function () {
        const form = $(this).closest('form');
        form.find('[name="password"], [name="password_confirm"]').attr('type', this.checked ? 'text' : 'password');
    });
    $(document).on('submit', '#FormAddAccount', function (event) {
        event.preventDefault();
        const form = $(this);
        const button = $('#account_add_button').prop('disabled', true);
        $.ajax({ url: '_Page/Account/ProsesTambahAccount.php', type: 'POST', data: form.serialize(), dataType: 'json' })
            .done(function (response) {
                if (response.status !== 'success') {
                    tampilkanError(form, '#add_account_error', response);
                    return;
                }
                modal('ModalTambahAccount').hide();
                $('#account_filter_page').val('1');
                toastSukses('Akun berhasil ditambahkan.');
                muatTabel();
            }).fail(function (xhr) {
                tampilkanError(form, '#add_account_error', xhr.responseJSON || {});
            }).always(function () { button.prop('disabled', false); });
    });

    // ---------- Form edit data dan foto akun ----------
    $(document).on('click', '.account-edit', function () {
        const id = $(this).data('id');
        $('#FormEditAccountContainer').html('<div class="text-center text-muted">Memuat formulir...</div>');
        $('#account_edit_button').prop('disabled', true);
        modal('ModalEditAccount').show();
        $.post('_Page/Account/FormEditAccount.php', { accountId: id, csrf_token: tokenCsrf() }).done(function (html) {
            $('#FormEditAccountContainer').html(html);
            $('#account_edit_button').prop('disabled', !$('#FormEditAccount').length);
            $('#edit_account_name').trigger('focus');
        }).fail(function () {
            $('#FormEditAccountContainer').html('<div class="alert alert-danger">Form edit gagal dimuat.</div>');
        });
    });
    $(document).on('click keydown', '.account-photo-dropzone', function (event) {
        if (event.type === 'keydown' && event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        event.preventDefault();
        $('#' + $(this).data('account-photo-dropzone')).trigger('click');
    });
    $(document).on('change', '#edit_account_photo', function () {
        const file = this.files && this.files[0];
        $(this).closest('form').find('[data-account-photo-name]').text(file ? file.name : 'Belum ada file dipilih');
        if (file) {
            $('#delete_account_photo').prop('checked', false);
        }
    });
    $(document).on('dragover', '.account-photo-dropzone', function (event) {
        event.preventDefault();
        $(this).addClass('is-dragover');
    }).on('dragleave', '.account-photo-dropzone', function () {
        $(this).removeClass('is-dragover');
    }).on('drop', '.account-photo-dropzone', function (event) {
        event.preventDefault();
        $(this).removeClass('is-dragover');
        const files = event.originalEvent.dataTransfer.files;
        const input = document.getElementById($(this).data('account-photo-dropzone'));
        if (files.length && input) {
            const transfer = new DataTransfer();
            transfer.items.add(files[0]);
            input.files = transfer.files;
            $(input).trigger('change');
        }
    });
    $(document).on('change', '#delete_account_photo', function () {
        if (this.checked) {
            $('#edit_account_photo').val('').trigger('change');
        }
    });
    $(document).on('submit', '#FormEditAccount', function (event) {
        event.preventDefault();
        const form = this;
        const button = $('#account_edit_button').prop('disabled', true);
        $.ajax({
            url: '_Page/Account/ProsesEditAccount.php', type: 'POST', data: new FormData(form),
            dataType: 'json', processData: false, contentType: false
        }).done(function (response) {
            if (response.status !== 'success') {
                tampilkanError($(form), '#edit_account_error', response);
                return;
            }
            modal('ModalEditAccount').hide();
            toastSukses('Data akun berhasil diperbarui.');
            muatTabel();
        }).fail(function (xhr) {
            tampilkanError($(form), '#edit_account_error', xhr.responseJSON || {});
        }).always(function () { button.prop('disabled', false); });
    });

    // ---------- Form perubahan izin account_permission ----------
    $(document).on('click', '.account-permission', function () {
        const id = $(this).data('id');
        $('#FormPermissionAccountContainer').html('<div class="text-center text-muted">Memuat izin...</div>');
        $('#account_permission_button').prop('disabled', true);
        modal('ModalPermissionAccount').show();
        $.post('_Page/Account/FormPermissionAccount.php', { accountId: id, csrf_token: tokenCsrf() }).done(function (html) {
            $('#FormPermissionAccountContainer').html(html);
            sinkronkanChecklist($('#FormPermissionAccount'));
            $('#account_permission_button').prop('disabled', !$('#FormPermissionAccount').length);
        }).fail(function () {
            $('#FormPermissionAccountContainer').html('<div class="alert alert-danger">Daftar izin gagal dimuat.</div>');
        });
    });
    $(document).on('submit', '#FormPermissionAccount', function (event) {
        event.preventDefault();
        const form = $(this);
        const button = $('#account_permission_button').prop('disabled', true);
        $.ajax({ url: '_Page/Account/ProsesIzinAccount.php', type: 'POST', data: form.serialize(), dataType: 'json' })
            .done(function (response) {
                if (response.status !== 'success') {
                    tampilkanError(form, '#account_permission_error', response);
                    return;
                }
                modal('ModalPermissionAccount').hide();
                toastSukses('Izin akun berhasil diperbarui.');
                muatTabel();
            }).fail(function (xhr) {
                tampilkanError(form, '#account_permission_error', xhr.responseJSON || {});
            }).always(function () { button.prop('disabled', false); });
    });

    // ---------- Modal detail akun ----------
    $(document).on('click', '.account-detail', function () {
        const target = $('#account_detail_body').html('<div class="text-center text-muted">Memuat detail...</div>');
        modal('ModalDetailAccount').show();
        requestDetail($(this).data('id'), 'detail').done(function (response) {
            if (response.status === 'success') {
                target.empty().append(renderRincian(response.data, true));
            } else {
                target.text(response.message || 'Detail akun gagal dimuat.');
            }
        }).fail(function () { target.text('Detail akun gagal dimuat.'); });
    });

    // ---------- Pratinjau dan hapus akun selain akun sendiri ----------
    $(document).on('click', '.account-delete', function () {
        const id = $(this).data('id');
        $('#delete_account_id').val(id);
        $('#account_delete_detail').html('<div class="text-center text-muted">Memuat pratinjau...</div>');
        $('#account_delete_error').addClass('d-none').text('');
        $('#account_delete_button').prop('disabled', true);
        modal('ModalHapusAccount').show();
        requestDetail(id, 'delete_preview').done(function (response) {
            if (response.status !== 'success') {
                $('#account_delete_detail').text(response.message || 'Pratinjau gagal dimuat.');
                return;
            }
            $('#account_delete_detail').empty().append(renderRincian(response.data, false));
            $('#account_delete_button').prop('disabled', Boolean(response.data.is_current_account));
        }).fail(function () { $('#account_delete_detail').text('Pratinjau gagal dimuat.'); });
    });
    $('#FormHapusAccount').on('submit', function (event) {
        event.preventDefault();
        const button = $('#account_delete_button').prop('disabled', true);
        $.ajax({ url: '_Page/Account/ProsesHapusAccount.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(function (response) {
                if (response.status !== 'success') {
                    $('#account_delete_error').removeClass('d-none').text(response.message || 'The account could not be deleted.');
                    button.prop('disabled', false);
                    return;
                }
                modal('ModalHapusAccount').hide();
                toastSukses('Akun berhasil dihapus.');
                muatTabel();
            }).fail(function (xhr) {
                $('#account_delete_error').removeClass('d-none').text((xhr.responseJSON || {}).message || 'The account could not be deleted.');
                button.prop('disabled', false);
            });
    });

    // ---------- Dropdown aksi tabel tidak terpotong pembungkus tabel ----------
    $(document).on('show.bs.dropdown', '.account-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('accountPlaceholder')) {
            return;
        }
        const placeholder = document.createComment('account-dropdown');
        menu.before(placeholder);
        menu.data('accountPlaceholder', placeholder);
        $('body').append(menu);
    }).on('hidden.bs.dropdown', '.account-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () { return Boolean($(this).data('accountPlaceholder')); }).first();
        const placeholder = menu.data('accountPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('accountPlaceholder');
    });
});

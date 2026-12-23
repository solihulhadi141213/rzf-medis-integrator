$(document).ready(function () {
    // ---------- Notifikasi dan token ----------
    function tampilkanToastSukses(pesan) {
        const elemen = document.getElementById('toastSuccess');
        if (!elemen || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }

        $('#toastMessage').text(pesan || 'Level akses berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(elemen, { delay: 2500 }).show();
    }

    function ambilTokenCsrf() {
        return String($('#account_level_csrf').val() || '');
    }

    function potongTeks(nilai, panjangMaksimal) {
        const teks = String(nilai == null ? '' : nilai);
        return teks.length > panjangMaksimal
            ? teks.slice(0, panjangMaksimal - 1) + 'â€¦'
            : teks;
    }

    // ---------- Render aksi berdasarkan permission ----------
    function buatMenuAksi(id, izin, levelSaatIni) {
        const aksi = [];

        if (izin.detail) {
            aksi.push($('<li>').append(
                $('<button type="button" class="dropdown-item account-level-detail">')
                    .attr('data-id', id)
                    .text('Detail')
            ));
        }
        if (izin.update) {
            aksi.push($('<li>').append(
                $('<button type="button" class="dropdown-item account-level-edit">')
                    .attr('data-id', id)
                    .text('Edit')
            ));
        }
        if (izin.delete) {
            const tombolHapus = $('<button type="button" class="dropdown-item text-danger account-level-delete">')
                .attr('data-id', id);
            if (Number(id) === Number(levelSaatIni)) {
                tombolHapus.prop('disabled', true).attr('title', 'Level yang sedang digunakan akun Anda tidak dapat dihapus.');
                tombolHapus.text('Hapus (level Anda)');
            } else {
                tombolHapus.text('Hapus');
            }
            aksi.push($('<li>').append(tombolHapus));
        }

        if (aksi.length === 0) {
            return $('<td class="text-center">').text('-');
        }

        const menu = $('<ul class="dropdown-menu dropdown-menu-end">');
        aksi.forEach(function (item) {
            menu.append(item);
        });

        const tombolOpsi = $('<button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi">')
            .append('<i class="bi bi-three-dots-vertical" aria-hidden="true"></i>');
        const dropdown = $('<div class="dropdown">').append(tombolOpsi, menu);

        return $('<td class="text-center">').append(dropdown);
    }

    // ---------- Render tabel dan paginasi ----------
    function renderTable(data) {
        const target = $('#tabel_account_level').empty();
        const rows = Array.isArray(data.rows) ? data.rows : [];
        const izin = data.permissions || {};

        if (rows.length === 0) {
            target.append(
                $('<tr>').attr({ 'data-page': data.page, 'data-page-count': data.page_count }).append(
                    $('<td colspan="5" class="text-center text-muted py-4">').text('Data level akses tidak ditemukan.')
                )
            );
        }

        rows.forEach(function (item, index) {
            const id = Number(item.id_account_level);
            const baris = $('<tr>');
            if (index === 0) {
                baris.attr({ 'data-page': data.page, 'data-page-count': data.page_count });
            }

            $('<td class="text-center">')
                .text(((Number(data.page) - 1) * Number(data.limit)) + index + 1)
                .appendTo(baris);
            const namaLevel = $('<td>')
                .attr('title', String(item.level_name || ''))
                .appendTo(baris);
            // Nama level dapat diklik untuk membuka detail bila pengguna memiliki izin.
            if (izin.detail) {
                $('<button type="button" class="btn btn-link p-0 text-start text-decoration-none account-level-detail">')
                    .attr('data-id', id)
                    .text(potongTeks(item.level_name, 80))
                    .appendTo(namaLevel);
            } else {
                namaLevel.text(potongTeks(item.level_name, 80));
            }
            $('<td>')
                .attr('title', String(item.level_description || ''))
                .text(potongTeks(item.level_description, 120) || '-')
                .appendTo(baris);
            $('<td class="text-center">')
                .text(Number(item.account_count) || 0)
                .appendTo(baris);

            baris.append(buatMenuAksi(id, izin, data.current_level_id));
            target.append(baris);
        });

        const halaman = Number(data.page) || 1;
        const jumlahHalaman = Number(data.page_count) || 0;
        $('#account_level_page_info').text(halaman + ' / ' + jumlahHalaman + ' (' + (Number(data.total) || 0) + ' data)');
        $('#account_level_filter_page').val(halaman);
        $('#account_level_previous_page').prop('disabled', halaman <= 1);
        $('#account_level_next_page').prop('disabled', jumlahHalaman === 0 || halaman >= jumlahHalaman);
    }

    function muatTabel() {
        const target = $('#tabel_account_level').addClass('blur-loading');
        $.ajax({
            type: 'POST',
            url: '_Page/AccountLevel/TabelAccountLevel.php',
            dataType: 'json',
            data: $('#FormFilterAccountLevel').serialize()
        }).done(function (response) {
            if (response.status !== 'success') {
                target.html(
                    $('<tr>').append(
                        $('<td colspan="5" class="text-center text-danger py-4">')
                            .text(response.message || 'Data level akses gagal dimuat.')
                    )
                );
                return;
            }

            target.css('opacity', 0);
            setTimeout(function () {
                renderTable(response.data);
                target.css('opacity', 1);
            }, 100);
        }).fail(function () {
            target.html('<tr><td colspan="5" class="text-center text-danger py-4">Data level akses gagal dimuat.</td></tr>');
        }).always(function () {
            setTimeout(function () {
                target.removeClass('blur-loading');
            }, 160);
        });
    }

    // ---------- Render detail level dan referensi fitur ----------
    function renderDetail(data, sertakanDampak) {
        const tabel = $('<table class="table table-sm table-borderless mb-0"><tbody></tbody></table>');
        const rincian = sertakanDampak
            ? [['Nama Level', data.level_name], ['Deskripsi', data.level_description]]
            : [
                ['ID', data.id_account_level],
                ['Nama Level', data.level_name],
                ['Deskripsi', data.level_description],
                ['Jumlah Akun', data.account_count || 0]
            ];

        rincian.forEach(function (item) {
            const baris = $('<tr>');
            $('<th scope="row" class="text-nowrap pe-3">').text(item[0]).appendTo(baris);
            $('<td class="text-break">').text(item[1] == null || item[1] === '' ? '-' : item[1]).appendTo(baris);
            tabel.find('tbody').append(baris);
        });

        const konten = $('<div>').append(tabel);
        if (sertakanDampak) {
            return konten;
        }

        const features = Array.isArray(data.features) ? data.features : [];
        const fiturTerpilih = features.filter(function (fitur) {
            return Number(fitur.is_selected) === 1;
        }).length;
        const bagianFitur = $('<div class="mt-3">');
        $('<h3 class="h6 mb-2">').text('Daftar service feature (' + fiturTerpilih + ' dipilih dari ' + features.length + ')').appendTo(bagianFitur);

        if (features.length === 0) {
            $('<p class="text-muted mb-0">').text('Tidak ada service feature tersedia.').appendTo(bagianFitur);
            return konten.append(bagianFitur);
        }

        const daftar = $('<div class="account-level-detail-features">');
        const kelompok = new Map();
        features.forEach(function (fitur) {
            const kategori = String(fitur.feature_category || 'Lainnya');
            if (!kelompok.has(kategori)) {
                kelompok.set(kategori, []);
            }
            kelompok.get(kategori).push(fitur);
        });
        kelompok.forEach(function (items, kategori) {
            const grup = $('<section class="list-group mb-3">');
            $('<div class="list-group-item list-group-item-light fw-semibold">').text(kategori).appendTo(grup);
            items.forEach(function (fitur) {
                const baris = $('<div class="list-group-item d-flex align-items-start gap-2">');
                $('<i class="bi mt-1" aria-hidden="true">')
                    .addClass(Number(fitur.is_selected) === 1 ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted')
                    .appendTo(baris);
                const teks = $('<span>').append($('<strong>').text(fitur.feature_name));
                if (fitur.feature_description) {
                    $('<small class="d-block text-muted">').text(fitur.feature_description).appendTo(teks);
                }
                baris.append(teks).appendTo(grup);
            });
            daftar.append(grup);
        });

        return konten.append(bagianFitur.append(daftar));
    }
    function mintaDetail(id, aksi) {
        return $.ajax({
            type: 'POST',
            url: '_Page/AccountLevel/ProsesDetail.php',
            dataType: 'json',
            data: {
                id_account_level: id,
                action: aksi || 'detail',
                csrf_token: ambilTokenCsrf()
            }
        });
    }

    function tampilkanValidasi(form, pemilihError, response) {
        const kotakError = $(pemilihError);
        const pesan = [];
        form.find('.is-invalid').removeClass('is-invalid');

        if (response.errors) {
            Object.keys(response.errors).forEach(function (field) {
                form.find(':input[name="' + field + '"], :input[name="' + field + '[]"]').addClass('is-invalid');
                pesan.push(response.errors[field]);
            });
        }

        kotakError.removeClass('d-none').text(
            pesan.length ? pesan.join(' ') : (response.message || 'The request could not be completed.')
        );
    }

    // ---------- Sinkronisasi pilihan semua fitur dan kategori ----------
    function sinkronkanPilihanFitur(form) {
        const kotakFitur = form.find('.account-level-feature-checkbox');
        form.find('.account-level-category-all').each(function () {
            const kategori = $(this).data('category');
            const anggota = kotakFitur.filter('[data-category="' + kategori + '"]');
            $(this).prop('checked', anggota.length > 0 && anggota.filter(':checked').length === anggota.length);
        });
        form.find('.account-level-check-all').prop(
            'checked', kotakFitur.length > 0 && kotakFitur.filter(':checked').length === kotakFitur.length
        );
    }

    $(document).on('change', '.account-level-check-all', function () {
        const form = $(this).closest('form');
        form.find('.account-level-feature-checkbox').prop('checked', this.checked);
        sinkronkanPilihanFitur(form);
    });
    $(document).on('change', '.account-level-category-all', function () {
        const form = $(this).closest('form');
        const kategori = $(this).data('category');
        form.find('.account-level-feature-checkbox[data-category="' + kategori + '"]').prop('checked', this.checked);
        sinkronkanPilihanFitur(form);
    });
    $(document).on('change', '.account-level-feature-checkbox', function () {
        sinkronkanPilihanFitur($(this).closest('form'));
    });

    // ---------- Dropdown opsi di luar area tabel ----------
    $(document).on('show.bs.dropdown', '.account-level-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('accountLevelPlaceholder')) {
            return;
        }

        const placeholder = document.createComment('account-level-dropdown');
        menu.before(placeholder);
        menu.data('accountLevelPlaceholder', placeholder);
        $('body').append(menu);
    }).on('hidden.bs.dropdown', '.account-level-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return Boolean($(this).data('accountLevelPlaceholder'));
        }).first();
        const placeholder = menu.data('accountLevelPlaceholder');

        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('accountLevelPlaceholder');
    });

    // ---------- Filter dan paginasi ----------
    muatTabel();
    $('#ModalFilterAccountLevel').on('shown.bs.modal', function () {
        $('#account_level_keyword').trigger('focus');
    });
    $('#FormFilterAccountLevel').on('submit', function (event) {
        event.preventDefault();
        $('#account_level_filter_page').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterAccountLevel')).hide();
        muatTabel();
    });
    $('#account_level_reset_filter').on('click', function () {
        $('#FormFilterAccountLevel')[0].reset();
        $('#account_level_filter_page').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterAccountLevel')).hide();
        muatTabel();
    });
    $('#account_level_previous_page').on('click', function () {
        const halaman = parseInt($('#account_level_filter_page').val(), 10) || 1;
        $('#account_level_filter_page').val(Math.max(1, halaman - 1));
        muatTabel();
    });
    $('#account_level_next_page').on('click', function () {
        const halaman = parseInt($('#account_level_filter_page').val(), 10) || 1;
        $('#account_level_filter_page').val(halaman + 1);
        muatTabel();
    });

    // ---------- Tambah level dengan izin Create Account Level ----------
    $('#ModalTambahAccountLevel').on('show.bs.modal', function () {
        $('#FormAddAccountLevelContainer').html('<div class="text-center text-muted">Memuat form...</div>');
        $('#account_level_add_button').prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: '_Page/AccountLevel/FormAddAccountLevel.php',
            data: { csrf_token: ambilTokenCsrf() }
        }).done(function (html) {
            $('#FormAddAccountLevelContainer').html(html);
            sinkronkanPilihanFitur($('#FormAddAccountLevel'));
            $('#account_level_add_button').prop('disabled', !$('#FormAddAccountLevelContainer').find('form').length);
            $('#add_level_name').trigger('focus');
        }).fail(function () {
            $('#FormAddAccountLevelContainer').html('<div class="alert alert-danger">Form tambah gagal dimuat.</div>');
        });
    });
    $(document).on('submit', '#FormAddAccountLevel', function (event) {
        event.preventDefault();
        const form = $(this);
        const tombol = $('#account_level_add_button').prop('disabled', true);

        $.ajax({
            url: '_Page/AccountLevel/ProsesTambah.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                tampilkanValidasi(form, '#add_account_level_error', response);
                return;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalTambahAccountLevel')).hide();
            $('#account_level_filter_page').val('1');
            tampilkanToastSukses('Level akses berhasil ditambahkan.');
            muatTabel();
        }).fail(function (xhr) {
            tampilkanValidasi(form, '#add_account_level_error', xhr.responseJSON || {});
        }).always(function () {
            tombol.prop('disabled', false);
        });
    });

    // ---------- Edit level dengan izin Update Account Level ----------
    $(document).on('click', '.account-level-edit', function () {
        const id = $(this).data('id');
        $('#FormEditAccountLevelContainer').html('<div class="text-center text-muted">Memuat form...</div>');
        $('#account_level_edit_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalEditAccountLevel')).show();

        $.ajax({
            type: 'POST',
            url: '_Page/AccountLevel/FormEditAccountLevel.php',
            data: { id_account_level: id, csrf_token: ambilTokenCsrf() }
        }).done(function (html) {
            $('#FormEditAccountLevelContainer').html(html);
            sinkronkanPilihanFitur($('#FormEditAccountLevel'));
            $('#account_level_edit_button').prop('disabled', !$('#FormEditAccountLevelContainer').find('form').length);
            $('#edit_level_name').trigger('focus');
        }).fail(function () {
            $('#FormEditAccountLevelContainer').html('<div class="alert alert-danger">Form edit gagal dimuat.</div>');
        });
    });
    $(document).on('submit', '#FormEditAccountLevel', function (event) {
        event.preventDefault();
        const form = $(this);
        const tombol = $('#account_level_edit_button').prop('disabled', true);

        $.ajax({
            url: '_Page/AccountLevel/ProsesEdit.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                tampilkanValidasi(form, '#edit_account_level_error', response);
                return;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalEditAccountLevel')).hide();
            tampilkanToastSukses('Level akses berhasil diperbarui.');
            muatTabel();
        }).fail(function (xhr) {
            tampilkanValidasi(form, '#edit_account_level_error', xhr.responseJSON || {});
        }).always(function () {
            tombol.prop('disabled', false);
        });
    });

    // ---------- Detail level dengan izin Detail Account Level ----------
    $(document).on('click', '.account-level-detail', function () {
        const target = $('#account_level_detail_body').html('<div class="text-center text-muted">Memuat detail...</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalDetailAccountLevel')).show();

        mintaDetail($(this).data('id'), 'detail').done(function (response) {
            if (response.status === 'success') {
                target.empty().append(renderDetail(response.data, false));
            } else {
                target.text(response.message || 'Detail level akses gagal dimuat.');
            }
        }).fail(function () {
            target.text('Detail level akses gagal dimuat.');
        });
    });

    // ---------- Pratinjau dan hapus dengan izin Delete Account Level ----------
    $(document).on('click', '.account-level-delete', function () {
        const id = $(this).data('id');
        $('#delete_account_level_id').val(id);
        $('#account_level_delete_detail').html('<div class="text-center text-muted">Memuat pratinjau...</div>');
        $('#account_level_delete_error').addClass('d-none').text('');
        $('#account_level_delete_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusAccountLevel')).show();

        mintaDetail(id, 'delete_preview').done(function (response) {
            if (response.status !== 'success') {
                $('#account_level_delete_detail').text(response.message || 'Pratinjau gagal dimuat.');
                return;
            }

            $('#account_level_delete_detail').empty().append(renderDetail(response.data, true));
            $('#account_level_delete_button').prop('disabled', Boolean(response.data.is_current_level));
        }).fail(function () {
            $('#account_level_delete_detail').text('Pratinjau gagal dimuat.');
        });
    });
    $('#FormHapusAccountLevel').on('submit', function (event) {
        event.preventDefault();
        const tombol = $('#account_level_delete_button').prop('disabled', true);

        $.ajax({
            url: '_Page/AccountLevel/ProsesHapus.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                $('#account_level_delete_error').removeClass('d-none').text(response.message || 'The account level could not be deleted.');
                tombol.prop('disabled', false);
                return;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusAccountLevel')).hide();
            tampilkanToastSukses('Level akses berhasil dihapus.');
            muatTabel();
        }).fail(function (xhr) {
            const response = xhr.responseJSON || {};
            $('#account_level_delete_error').removeClass('d-none').text(response.message || 'The account level could not be deleted.');
            tombol.prop('disabled', false);
        });
    });
});

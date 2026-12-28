$(document).ready(function () {
    // ---------- Notifikasi dan token ----------
    function tampilkanToastSukses(pesan) {
        const elemen = document.getElementById('toastSuccess');
        if (!elemen || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }

        $('#toastMessage').text(pesan || 'Kode fitur berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(elemen, { delay: 2500 }).show();
    }

    function ambilTokenCsrf() {
        return String($('#features_csrf').val() || '');
    }

    function potongTeks(nilai, panjangMaksimal) {
        const teks = String(nilai == null ? '' : nilai);
        return teks.length > panjangMaksimal
            ? teks.slice(0, panjangMaksimal - 1) + '…'
            : teks;
    }

    // ---------- Render kategori dan opsi aksi ----------
    function perbaruiKategori(kategori) {
        const select = $('#features_category');
        const terpilih = select.val() || '';

        select.empty().append(new Option('Semua kategori', ''));
        (kategori || []).forEach(function (namaKategori) {
            select.append(new Option(namaKategori, namaKategori, false, namaKategori === terpilih));
        });

        if (terpilih && !kategori.includes(terpilih)) {
            select.val('');
        }
    }

    function buatMenuAksi(id, izin) {
        const aksi = [];

        if (izin.detail) {
            aksi.push($('<li>').append(
                $('<button type="button" class="dropdown-item feature-detail">')
                    .attr('data-id', id)
                    .text('Detail')
            ));
        }
        if (izin.update) {
            aksi.push($('<li>').append(
                $('<button type="button" class="dropdown-item feature-edit">')
                    .attr('data-id', id)
                    .text('Edit')
            ));
        }
        if (izin.delete) {
            aksi.push($('<li>').append(
                $('<button type="button" class="dropdown-item text-danger feature-delete">')
                    .attr('data-id', id)
                    .text('Hapus')
            ));
        }

        if (aksi.length === 0) {
            return $('<td class="text-center">').text('-');
        }

        const menu = $('<ul class="dropdown-menu dropdown-menu-end">');
        aksi.forEach(function (item) {
            menu.append(item);
        });
        const tombol = $('<button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi">')
            .append('<i class="bi bi-three-dots-vertical" aria-hidden="true"></i>');
        const dropdown = $('<div class="dropdown">').append(tombol, menu);

        return $('<td class="text-center">').append(dropdown);
    }

    // ---------- Render tabel dan paginasi ----------
    function renderTable(data) {
        const target = $('#tabel_features').empty();
        const rows = Array.isArray(data.rows) ? data.rows : [];
        const izin = data.permissions || {};

        if (rows.length === 0) {
            target.append(
                $('<tr>').attr({ 'data-page': data.page, 'data-page-count': data.page_count }).append(
                    $('<td colspan="5" class="text-center text-muted py-4">').text('Kode fitur tidak ditemukan.')
                )
            );
        }

        rows.forEach(function (item, index) {
            const id = Number(item.id_service_feature);
            const baris = $('<tr>');

            if (index === 0) {
                baris.attr({ 'data-page': data.page, 'data-page-count': data.page_count });
            }

            $('<td class="text-center">')
                .text(((Number(data.page) - 1) * Number(data.limit)) + index + 1)
                .appendTo(baris);
            const kodeFitur = $('<td class="font-monospace">')
                .attr('title', String(item.feature_name || ''))
                .appendTo(baris);
            // Kode fitur dapat diklik untuk membuka detail bila pengguna memiliki izin.
            if (izin.detail) {
                $('<button type="button" class="btn btn-link p-0 text-start text-decoration-none font-monospace feature-detail">')
                    .attr('data-id', id)
                    .text(potongTeks(item.feature_name, 80))
                    .appendTo(kodeFitur);
            } else {
                kodeFitur.text(potongTeks(item.feature_name, 80));
            }
            $('<td>')
                .attr('title', String(item.feature_category || ''))
                .text(potongTeks(item.feature_category, 50))
                .appendTo(baris);
            $('<td>')
                .attr('title', String(item.feature_description || ''))
                .text(potongTeks(item.feature_description, 100) || '-')
                .appendTo(baris);

            baris.append(buatMenuAksi(id, izin));
            target.append(baris);
        });

        const halaman = Number(data.page) || 1;
        const jumlahHalaman = Number(data.page_count) || 0;
        $('#features_page_info').text(halaman + ' / ' + jumlahHalaman + ' (' + (Number(data.total) || 0) + ' data)');
        $('#features_filter_page').val(halaman);
        $('#features_previous_page').prop('disabled', halaman <= 1);
        $('#features_next_page').prop('disabled', jumlahHalaman === 0 || halaman >= jumlahHalaman);
        perbaruiKategori(data.categories || []);
    }

    function muatTabel() {
        const target = $('#tabel_features').addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: '_Page/Features/TabelFeatures.php',
            dataType: 'json',
            data: $('#FormFilterFeatures').serialize()
        }).done(function (response) {
            if (response.status !== 'success') {
                target.html(
                    $('<tr>').append(
                        $('<td colspan="5" class="text-center text-danger py-4">')
                            .text(response.message || 'Data gagal dimuat.')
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
            target.html('<tr><td colspan="5" class="text-center text-danger py-4">Data gagal dimuat.</td></tr>');
        }).always(function () {
            setTimeout(function () {
                target.removeClass('blur-loading');
            }, 160);
        });
    }

    // ---------- Render detail dan validasi form ----------
    function renderDetails(data, sertakanReferensi) {
        const tabel = $('<table class="table table-sm table-borderless mb-0"><tbody></tbody></table>');
        const rincian = [
            ['ID', data.id_service_feature],
            ['Kode Fitur', data.feature_name],
            ['Kategori', data.feature_category],
            ['Deskripsi', data.feature_description || '-']
        ];

        rincian.forEach(function (item) {
            const baris = $('<tr>');
            $('<th scope="row" class="text-nowrap pe-3">').text(item[0]).appendTo(baris);
            $('<td class="text-break">').text(item[1] == null ? '-' : item[1]).appendTo(baris);
            tabel.find('tbody').append(baris);
        });

        if (sertakanReferensi) {
            const jumlah = data.reference_counts || {};
            [
                ['Referensi level akses', jumlah.level_count || 0],
                ['Izin akun', jumlah.account_count || 0]
            ].forEach(function (item) {
                const baris = $('<tr>');
                $('<th scope="row" class="text-nowrap pe-3">').text(item[0]).appendTo(baris);
                $('<td>').text(item[1]).appendTo(baris);
                tabel.find('tbody').append(baris);
            });
        }

        return tabel;
    }

    function mintaDetail(id, aksi) {
        return $.ajax({
            type: 'POST',
            url: '_Page/Features/ProsesDetail.php',
            dataType: 'json',
            data: {
                id_service_feature: id,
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
                form.find(':input[name="' + field + '"]').addClass('is-invalid');
                pesan.push(response.errors[field]);
            });
        }

        kotakError.removeClass('d-none').text(
            pesan.length ? pesan.join(' ') : (response.message || 'The request could not be completed.')
        );
    }

    // ---------- Select2 Kategori (10 per halaman dengan infinite scroll, dimuat ulang setiap dibuka, bisa input manual) ----------
    function initSelectKategori(select) {
        if (!select.length || typeof $.fn.select2 !== 'function') {
            return;
        }
        // Dropdown ditempelkan ke pembungkus select (bukan modal) agar posisinya tetap di bawah input.
        const parent = select.parent().addClass('position-relative');
        select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: parent,
            placeholder: 'Pilih atau ketik kategori',
            tags: true,
            language: {
                noResults: function () {
                    return 'Kategori tidak ditemukan';
                },
                searching: function () {
                    return 'Mencari...';
                },
                loadingMore: function () {
                    return 'Memuat data berikutnya...';
                }
            },
            // Kategori baru dari ketikan pengguna: spasi dirapikan, maksimal 255 karakter.
            createTag: function (params) {
                const teks = String(params.term || '').replace(/\s+/g, ' ').trim();
                if (teks === '' || teks.length > 255) {
                    return null;
                }
                return { id: teks, text: teks, newTag: true };
            },
            templateResult: function (item) {
                return item.newTag ? $('<span>').text(item.text + ' (kategori baru)') : item.text;
            },
            ajax: {
                url: '_Page/Features/Select2Category.php',
                dataType: 'json',
                delay: 250,
                cache: false,
                data: function (params) {
                    return { q: params.term || '', page: params.page || 1 };
                },
                processResults: function (data) {
                    return {
                        results: Array.isArray(data.results) ? data.results : [],
                        pagination: { more: !!(data.pagination && data.pagination.more) }
                    };
                }
            }
        });
    }

    // ---------- Dropdown opsi di luar area tabel ----------
    $(document).on('show.bs.dropdown', '.features-table-wrap .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('featuresPlaceholder')) {
            return;
        }

        const placeholder = document.createComment('features-dropdown');
        menu.before(placeholder);
        menu.data('featuresPlaceholder', placeholder);
        $('body').append(menu);
    }).on('hidden.bs.dropdown', '.features-table-wrap .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return Boolean($(this).data('featuresPlaceholder'));
        }).first();
        const placeholder = menu.data('featuresPlaceholder');

        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('featuresPlaceholder');
    });

    // ---------- Filter dan paginasi ----------
    muatTabel();
    $('#ModalFilterFeatures').on('shown.bs.modal', function () {
        $('#features_keyword').trigger('focus');
    });
    $('#FormFilterFeatures').on('submit', function (event) {
        event.preventDefault();
        $('#features_filter_page').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterFeatures')).hide();
        muatTabel();
    });
    $('#features_reset_filter').on('click', function () {
        $('#FormFilterFeatures')[0].reset();
        $('#features_filter_page').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterFeatures')).hide();
        muatTabel();
    });
    $('#features_previous_page').on('click', function () {
        const halaman = parseInt($('#features_filter_page').val(), 10) || 1;
        $('#features_filter_page').val(Math.max(1, halaman - 1));
        muatTabel();
    });
    $('#features_next_page').on('click', function () {
        const halaman = parseInt($('#features_filter_page').val(), 10) || 1;
        $('#features_filter_page').val(halaman + 1);
        muatTabel();
    });

    // ---------- Tambah kode fitur dengan permission Create Kode Fitur ----------
    $('#ModalTambahFeatures').on('show.bs.modal', function () {
        $('#FormAddFeaturesContainer').html('<div class="text-center text-muted">Memuat form...</div>');
        $('#features_add_button').prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: '_Page/Features/FormAddFeatures.php',
            data: { csrf_token: ambilTokenCsrf() }
        }).done(function (html) {
            $('#FormAddFeaturesContainer').html(html);
            $('#features_add_button').prop('disabled', !$('#FormAddFeaturesContainer').find('form').length);
            initSelectKategori($('#add_feature_category'));
            $('#add_feature_name').trigger('focus');
        }).fail(function () {
            $('#FormAddFeaturesContainer').html('<div class="alert alert-danger">Form tambah gagal dimuat.</div>');
        });
    });
    $(document).on('submit', '#FormAddFeatures', function (event) {
        event.preventDefault();
        const form = $(this);
        const tombol = $('#features_add_button').prop('disabled', true);

        $.ajax({
            url: '_Page/Features/ProsesTambah.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                tampilkanValidasi(form, '#add_feature_error', response);
                return;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalTambahFeatures')).hide();
            $('#features_filter_page').val('1');
            tampilkanToastSukses('Kode fitur berhasil ditambahkan.');
            muatTabel();
        }).fail(function (xhr) {
            tampilkanValidasi(form, '#add_feature_error', xhr.responseJSON || {});
        }).always(function () {
            tombol.prop('disabled', false);
        });
    });

    // ---------- Edit metadata dengan permission Update Kode Fitur ----------
    $(document).on('click', '.feature-edit', function () {
        const id = $(this).data('id');
        $('#FormEditFeaturesContainer').html('<div class="text-center text-muted">Memuat form...</div>');
        $('#features_edit_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalEditFeatures')).show();

        $.ajax({
            type: 'POST',
            url: '_Page/Features/FormEditFeatures.php',
            data: { id_service_feature: id, csrf_token: ambilTokenCsrf() }
        }).done(function (html) {
            $('#FormEditFeaturesContainer').html(html);
            $('#features_edit_button').prop('disabled', !$('#FormEditFeaturesContainer').find('form').length);
            initSelectKategori($('#edit_feature_category'));
            $('#edit_feature_description').trigger('focus');
        }).fail(function () {
            $('#FormEditFeaturesContainer').html('<div class="alert alert-danger">Form edit gagal dimuat.</div>');
        });
    });
    $(document).on('submit', '#FormEditFeatures', function (event) {
        event.preventDefault();
        const form = $(this);
        const tombol = $('#features_edit_button').prop('disabled', true);

        $.ajax({
            url: '_Page/Features/ProsesEdit.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                tampilkanValidasi(form, '#edit_feature_error', response);
                return;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalEditFeatures')).hide();
            tampilkanToastSukses('Metadata kode fitur berhasil diperbarui.');
            muatTabel();
        }).fail(function (xhr) {
            tampilkanValidasi(form, '#edit_feature_error', xhr.responseJSON || {});
        }).always(function () {
            tombol.prop('disabled', false);
        });
    });

    // ---------- Detail kode fitur dengan permission Detail Kode Fitur ----------
    $(document).on('click', '.feature-detail', function () {
        const target = $('#features_detail_body').html('<div class="text-center text-muted">Memuat detail...</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalDetailFeatures')).show();

        mintaDetail($(this).data('id'), 'detail').done(function (response) {
            if (response.status === 'success') {
                target.empty().append(renderDetails(response.data, true));
            } else {
                target.text(response.message || 'Detail kode fitur gagal dimuat.');
            }
        }).fail(function () {
            target.text('Detail kode fitur gagal dimuat.');
        });
    });

    // ---------- Pratinjau dan hapus dengan permission Delete Kode Fitur ----------
    $(document).on('click', '.feature-delete', function () {
        const id = $(this).data('id');
        $('#delete_feature_id').val(id);
        $('#features_delete_detail').html('<div class="text-center text-muted">Memuat pratinjau...</div>');
        $('#features_delete_error').addClass('d-none').text('');
        $('#features_delete_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusFeatures')).show();

        mintaDetail(id, 'delete_preview').done(function (response) {
            if (response.status !== 'success') {
                $('#features_delete_detail').text(response.message || 'Pratinjau gagal dimuat.');
                return;
            }

            const data = response.data;
            const preview = renderDetails(data, false);
            const jumlah = data.reference_counts || {};
            const masihDigunakan = Number(jumlah.level_count || 0) + Number(jumlah.account_count || 0) > 0;
            const peringatan = $('<div class="alert mt-3 mb-0">')
                .addClass(masihDigunakan ? 'alert-warning' : 'alert-info');
            peringatan.text(
                'Referensi level akses: ' + (jumlah.level_count || 0)
                + '; izin akun: ' + (jumlah.account_count || 0) + '. '
                + (masihDigunakan
                    ? 'Hapus seluruh referensi melalui halaman akses terkait sebelum menghapus kode ini.'
                    : 'Kode fitur tidak sedang dirujuk dan dapat dihapus.')
            );
            $('#features_delete_detail').empty().append(preview, peringatan);
            $('#features_delete_button').prop('disabled', masihDigunakan);
        }).fail(function () {
            $('#features_delete_detail').text('Pratinjau gagal dimuat.');
        });
    });
    $('#FormHapusFeatures').on('submit', function (event) {
        event.preventDefault();
        const tombol = $('#features_delete_button').prop('disabled', true);

        $.ajax({
            url: '_Page/Features/ProsesHapus.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                $('#features_delete_error').removeClass('d-none').text(response.message || 'The feature code could not be deleted.');
                tombol.prop('disabled', false);
                return;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusFeatures')).hide();
            tampilkanToastSukses('Kode fitur berhasil dihapus.');
            muatTabel();
        }).fail(function (xhr) {
            const response = xhr.responseJSON || {};
            $('#features_delete_error').removeClass('d-none').text(response.message || 'The feature code could not be deleted.');
            tombol.prop('disabled', false);
        });
    });
});

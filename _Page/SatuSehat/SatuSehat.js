$(document).ready(function () {
    // ---------- Notifikasi dan pemuatan tabel ----------
    function toastSuccess(message) {
        var element = document.getElementById('toastSuccess');
        if (!element || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(message || 'Pengaturan kredensial berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(element, { delay: 2500 }).show();
    }

    function loadTable() {
        var target = $('#tabel_satusehat');
        target.addClass('blur-loading');
        $.ajax({ type: 'POST', url: '_Page/SatuSehat/TabelSatuSehat.php', data: $('#FormFilterSatuSehat').serialize() })
            .done(function (html) {
                var rows = $('<div>').html(html).find('tr');
                var first = rows.first();
                var count = parseInt(first.attr('data-page-count'), 10) || 0;
                var page = parseInt(first.attr('data-current-page'), 10) || 0;
                target.css('opacity', 0);
                setTimeout(function () {
                    target.html(rows).css('opacity', 1);
                    $('#satusehat_page_info').text(page + ' / ' + count);
                    if (page > 0) $('#satusehat_page_filter').val(page);
                    $('#satusehat_previous_page').prop('disabled', page <= 1);
                    $('#satusehat_next_page').prop('disabled', page <= 0 || page >= count);
                    setTimeout(function () { target.removeClass('blur-loading'); }, 200);
                }, 120);
            })
            .fail(function () {
                target.html('<tr><td colspan="6" class="text-center text-danger py-4">Data kredensial gagal dimuat.</td></tr>').removeClass('blur-loading');
            });
    }

    function requestDetail(id) {
        return $.ajax({ type: 'POST', url: '_Page/SatuSehat/DetailSatuSehat.php', dataType: 'json', data: { credentialId: id } });
    }

    function detailRows(data, includeMeta) {
        var entries = [
            ['Nama Kredensial', data.credentialName], ['Base URL', data.baseUrl],
            ['Organization ID', data.organizationId]
        ];
        // Client ID dan Client Secret hanya ditampilkan pada modal detail, tidak pada konfirmasi hapus.
        if (includeMeta) entries.push(['Client ID', data.clientKey, true], ['Client Secret', data.secretKey, true]);
        entries.push(['Status', Number(data.status) === 1 ? 'Aktif' : 'Tidak aktif']);
        if (includeMeta) entries.push(['Token berlaku sampai', data.tokenExpired], ['Dibuat', data.createdDate], ['Diperbarui', data.updatedDate]);
        var table = $('<table class="table table-sm table-borderless mb-0"><tbody></tbody></table>');
        entries.forEach(function (entry) {
            var row = $('<tr>');
            $('<th scope="row" class="text-nowrap pe-3">').text(entry[0]).appendTo(row);
            var cell = $('<td class="text-break">').appendTo(row);
            if (entry[2] && entry[1]) cell.append(secretValue(entry[0], entry[1]));
            else cell.text(entry[1] || '-');
            table.find('tbody').append(row);
        });
        return table;
    }

    // ---------- Tampilkan / sembunyikan nilai rahasia ----------
    var MASK = '••••••••••••';

    function setToggleState(button, label, visible) {
        button.attr({ 'aria-label': (visible ? 'Sembunyikan ' : 'Tampilkan ') + label, title: visible ? 'Sembunyikan' : 'Tampilkan', 'aria-pressed': visible ? 'true' : 'false' })
            .find('i').toggleClass('bi-eye', !visible).toggleClass('bi-eye-slash', visible);
    }

    function secretValue(label, value) {
        var wrap = $('<div class="d-flex align-items-start gap-2">');
        var text = $('<span class="font-monospace flex-grow-1">').text(MASK).data('secret', value).appendTo(wrap);
        var button = $('<button type="button" class="btn btn-sm btn-outline-secondary py-0 satusehat-toggle-value"><i class="bi bi-eye" aria-hidden="true"></i></button>')
            .data('label', label).appendTo(wrap);
        setToggleState(button, label, false);
        text.attr('aria-label', label + ' disembunyikan');
        return wrap;
    }

    $(document).on('click', '.satusehat-toggle-value', function () {
        var button = $(this);
        var text = button.siblings('span');
        var visible = button.attr('aria-pressed') !== 'true';
        text.text(visible ? text.data('secret') : MASK).attr('aria-label', visible ? null : button.data('label') + ' disembunyikan');
        setToggleState(button, button.data('label'), visible);
    });

    $(document).on('click', '.satusehat-toggle-input', function () {
        var button = $(this);
        var input = $(button.data('target'));
        var visible = input.attr('type') === 'password';
        input.attr('type', visible ? 'text' : 'password');
        setToggleState(button, $('label[for="' + input.attr('id') + '"]').text().replace('*', '').trim(), visible);
    });

    function hideFormSecrets() {
        $('.satusehat-toggle-input').each(function () {
            var button = $(this);
            var input = $(button.data('target')).attr('type', 'password');
            setToggleState(button, $('label[for="' + input.attr('id') + '"]').text().replace('*', '').trim(), false);
        });
    }

    // ---------- Dropdown tabel dipindahkan ke body agar tidak terpotong ----------
    $(document).on('show.bs.dropdown', '.satusehat-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('satusehatPlaceholder')) return;
        var placeholder = document.createComment('satusehat-dropdown');
        menu.before(placeholder);
        menu.data('satusehatPlaceholder', placeholder);
        $('body').append(menu);
    }).on('hidden.bs.dropdown', '.satusehat-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () { return !!$(this).data('satusehatPlaceholder'); }).first();
        var placeholder = menu.data('satusehatPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('satusehatPlaceholder');
    });

    // ---------- Filter dan paging ----------
    loadTable();
    $('#ModalFilterSatuSehat').on('shown.bs.modal', function () { $('#satusehat_keyword').trigger('focus'); });
    $('#FormFilterSatuSehat').on('submit', function (event) {
        event.preventDefault();
        $('#satusehat_page_filter').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterSatuSehat')).hide();
        loadTable();
    });
    $('#satusehat_previous_page').on('click', function () { $('#satusehat_page_filter').val(Math.max(1, (parseInt($('#satusehat_page_filter').val(), 10) || 1) - 1)); loadTable(); });
    $('#satusehat_next_page').on('click', function () { $('#satusehat_page_filter').val((parseInt($('#satusehat_page_filter').val(), 10) || 1) + 1); loadTable(); });

    // ---------- Tambah dan edit kredensial ----------
    $('#ModalFormSatuSehat').on('show.bs.modal', function (event) {
        hideFormSecrets();
        if ($(event.relatedTarget).hasClass('satu-sehat-edit') || $(this).data('editing')) return;
        $('#FormSatuSehat')[0].reset();
        $('#satusehat_credential_id').val('');
        $('#ModalFormSatuSehatLabel').html('<i class="bi bi-shield-lock" aria-hidden="true"></i> Tambah Kredensial');
        $('#clientKey, #secretKey').prop('required', true);
        $('#client_key_help, #secret_key_help').text('Diisi saat menambahkan kredensial baru.');
        $('#satusehat_form_error').addClass('d-none').text('');
        $('#satusehat_save_button').prop('disabled', false);
    });
    $('#ModalFormSatuSehat').on('shown.bs.modal', function () { $(this).removeData('editing'); });
    $(document).on('click', '.satu-sehat-edit', function () {
        var id = $(this).data('id');
        $('#FormSatuSehat')[0].reset();
        $('#satusehat_credential_id').val(id);
        $('#satusehat_save_button').prop('disabled', true);
        $('#satusehat_form_error').addClass('d-none').text('');
        $('#ModalFormSatuSehatLabel').html('<i class="bi bi-shield-lock" aria-hidden="true"></i> Edit Kredensial');
        $('#clientKey, #secretKey').prop('required', true);
        $('#client_key_help, #secret_key_help').text('Ubah jika kredensial berubah.');
        hideFormSecrets();
        $('#ModalFormSatuSehat').data('editing', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFormSatuSehat')).show();
        requestDetail(id).done(function (response) {
            if (response.status !== 'success') {
                $('#satusehat_form_error').removeClass('d-none').text(response.message || 'Credential details could not be loaded.');
                return;
            }
            var data = response.data;
            $('#credentialName').val(data.credentialName);
            $('#baseUrl').val(data.baseUrl);
            $('#organizationId').val(data.organizationId);
            $('#clientKey').val(data.clientKey);
            $('#secretKey').val(data.secretKey);
            $('#satusehat_status').val(String(data.status));
            $('#satusehat_save_button').prop('disabled', false);
        }).fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Credential details could not be loaded.';
            $('#satusehat_form_error').removeClass('d-none').text(message);
        });
    });
    $('#FormSatuSehat').on('submit', function (event) {
        event.preventDefault();
        var button = $('#satusehat_save_button');
        var original = button.html();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');
        $('#satusehat_form_error').addClass('d-none').text('');
        $.ajax({ url: '_Page/SatuSehat/ProsesSimpan.php', type: 'POST', data: new FormData(this), dataType: 'json', processData: false, contentType: false })
            .done(function (response) {
                if (response.status !== 'success') { $('#satusehat_form_error').removeClass('d-none').text(response.message || 'The credential could not be saved.'); return; }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFormSatuSehat')).hide();
                toastSuccess(response.message); loadTable();
            }).fail(function (xhr) {
                var message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'The credential could not be saved.';
                $('#satusehat_form_error').removeClass('d-none').text(message);
            }).always(function () { button.prop('disabled', false).html(original); });
    });

    // ---------- Detail kredensial ----------
    $(document).on('click', '.satu-sehat-detail', function () {
        var body = $('#satusehat_detail_body').html('<div class="text-center text-muted">Memuat data...</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalDetailSatuSehat')).show();
        requestDetail($(this).data('id')).done(function (response) {
            if (response.status === 'success') body.empty().append(detailRows(response.data, true));
            else body.text(response.message || 'Credential details could not be loaded.');
        }).fail(function () { body.text('Credential details could not be loaded.'); });
    });

    // ---------- Konfirmasi dan proses penghapusan ----------
    $(document).on('click', '.satu-sehat-delete', function () {
        var id = $(this).data('id');
        $('#delete_satusehat_id').val(id);
        $('#delete_satusehat_details').html('<div class="text-muted small">Memuat detail kredensial...</div>');
        $('#satusehat_delete_error').addClass('d-none').text('');
        $('#satusehat_delete_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusSatuSehat')).show();
        requestDetail(id).done(function (response) {
            if (response.status === 'success') {
                $('#delete_satusehat_details').empty().append(detailRows(response.data, false));
                $('#satusehat_delete_button').prop('disabled', false);
            } else $('#delete_satusehat_details').text(response.message || 'Credential details could not be loaded.');
        }).fail(function () { $('#delete_satusehat_details').text('Credential details could not be loaded.'); });
    });
    $('#FormHapusSatuSehat').on('submit', function (event) {
        event.preventDefault();
        var button = $('#satusehat_delete_button');
        button.prop('disabled', true);
        $.ajax({ url: '_Page/SatuSehat/ProsesHapus.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(function (response) {
                if (response.status !== 'success') { $('#satusehat_delete_error').removeClass('d-none').text(response.message || 'The credential could not be deleted.'); button.prop('disabled', false); return; }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusSatuSehat')).hide();
                toastSuccess(response.message); loadTable();
            }).fail(function () { $('#satusehat_delete_error').removeClass('d-none').text('The credential could not be deleted.'); button.prop('disabled', false); });
    });

    // ---------- Uji koneksi OAuth tanpa menampilkan token ----------
    $(document).on('click', '.satu-sehat-test', function () {
        var result = $('#satusehat_test_result').html('<div class="text-center"><span class="spinner-border spinner-border-sm me-2"></span>Menguji koneksi...</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalUjiSatuSehat')).show();
        $.ajax({ url: '_Page/SatuSehat/UjiKoneksi.php', type: 'POST', dataType: 'json', data: { credentialId: $(this).data('id'), csrf_token: $('#FormSatuSehat [name="csrf_token"]').val() } })
            .done(function (response) {
                var alert = $('<div>').addClass('alert mb-0').addClass(response.status === 'success' ? 'alert-success' : 'alert-danger').text(response.message || 'Connection test completed.');
                if (response.http_status) alert.append($('<div class="small mt-2">').text('HTTP status: ' + response.http_status));
                if (response.endpoint_response !== undefined) {
                    alert.append($('<div class="small fw-semibold mt-3 mb-1">').text('Response endpoint'));
                    alert.append($('<pre class="small bg-body-tertiary border rounded p-2 mb-0 text-wrap">').text(JSON.stringify(response.endpoint_response, null, 2)));
                }
                result.empty().append(alert);
            }).fail(function () { result.text('The connection test could not be completed.'); });
    });
});

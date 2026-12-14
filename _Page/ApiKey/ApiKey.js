$(document).ready(function () {
    // ---------- State dan fungsi bantuan ----------
    var oneTimeKeys = {};

    function toastSuccess(message) {
        var element = document.getElementById('toastSuccess');
        if (!element || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(message || 'API Key berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(element, { delay: 3000 }).show();
    }

    function randomHex(length) {
        var bytes = new Uint8Array(length);
        window.crypto.getRandomValues(bytes);
        return Array.from(bytes, function (byte) { return byte.toString(16).padStart(2, '0'); }).join('');
    }

    function generateClientId() { $('#client_id').val('client_' + randomHex(16)); }
    function generateClientKey() { $('#client_key').val(randomHex(32)); }

    function loadTable() {
        var target = $('#tabel_api_key');
        target.addClass('blur-loading');
        $.ajax({ type: 'POST', url: '_Page/ApiKey/TabelApiKey.php', data: $('#FormFilterApiKey').serialize() })
            .done(function (html) {
                var rows = $('<div>').html(html).find('tr');
                var first = rows.first();
                var pages = parseInt(first.attr('data-page-count'), 10) || 0;
                var page = parseInt(first.attr('data-current-page'), 10) || 0;
                target.css('opacity', 0);
                setTimeout(function () {
                    target.html(rows).css('opacity', 1);
                    $('#api_key_page_info').text(page + ' / ' + pages);
                    if (page > 0) $('#api_key_page_filter').val(page);
                    $('#api_key_previous_page').prop('disabled', page <= 1);
                    $('#api_key_next_page').prop('disabled', page <= 0 || page >= pages);
                    setTimeout(function () { target.removeClass('blur-loading'); }, 200);
                }, 120);
            })
            .fail(function () {
                target.html('<tr><td colspan="5" class="text-center text-danger py-4">Data API Key gagal dimuat.</td></tr>').removeClass('blur-loading');
            });
    }

    function requestDetail(id) {
        return $.ajax({ type: 'POST', url: '_Page/ApiKey/DetailApiKey.php', dataType: 'json', data: { id_api_key: id } });
    }

    function appendDetailRow(table, label, value, copyValue) {
        var row = $('<tr>');
        $('<th scope="row" class="text-nowrap pe-3">').text(label).appendTo(row);
        var cell = $('<td class="text-break">');
        if (copyValue !== undefined) {
            var group = $('<div class="d-flex align-items-start gap-2">');
            $('<code class="font-monospace text-break flex-grow-1">').text(value).appendTo(group);
            $('<button type="button" class="btn btn-sm btn-outline-primary api-key-copy" aria-label="Salin ' + label + '"><i class="bi bi-clipboard" aria-hidden="true"></i></button>').attr('data-copy-value', copyValue).appendTo(group);
            cell.append(group);
        } else {
            cell.text(value || '-');
        }
        row.append(cell);
        table.find('tbody').append(row);
    }

    function renderDetail(data, target, includeKey) {
        var table = $('<table class="table table-sm table-borderless mb-0"><tbody></tbody></table>');
        appendDetailRow(table, 'Nama API', data.api_name);
        appendDetailRow(table, 'Deskripsi', data.api_description);
        appendDetailRow(table, 'Client ID', data.client_id, data.client_id);
        if (includeKey && oneTimeKeys[data.id_api_key]) {
            appendDetailRow(table, 'Client Key', oneTimeKeys[data.id_api_key], oneTimeKeys[data.id_api_key]);
        } else if (includeKey) {
            appendDetailRow(table, 'Client Key', 'Tidak dapat ditampilkan kembali. Buat Client Key baru melalui Edit API Key.');
        }
        appendDetailRow(table, 'Durasi token', data.expired_duration + ' jam');
        appendDetailRow(table, 'Status', Number(data.status) === 1 ? 'Aktif' : 'Tidak aktif');
        appendDetailRow(table, 'Dibuat', data.datetime_create);
        appendDetailRow(table, 'Diperbarui', data.datetime_update);
        target.empty().append(table);
    }

    // ---------- Dropdown tabel dipindahkan agar tidak terpotong ----------
    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        if (!$(this).closest('#ViewApiKey').length) return;
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('apiKeyPlaceholder')) return;
        var placeholder = document.createComment('api-key-dropdown');
        menu.before(placeholder);
        menu.data('apiKeyPlaceholder', placeholder);
        $('body').append(menu);
    }).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        if (!$(this).closest('#ViewApiKey').length && !$(this).data('apiKeyPlaceholder')) return;
        var menu = $('body > .dropdown-menu').filter(function () { return !!$(this).data('apiKeyPlaceholder'); }).first();
        var placeholder = menu.data('apiKeyPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('apiKeyPlaceholder');
    });

    // ---------- Filter dan paging ----------
    loadTable();
    $('#ModalFilterApiKey').on('shown.bs.modal', function () { $('#api_key_keyword').trigger('focus'); });
    $('#FormFilterApiKey').on('submit', function (event) {
        event.preventDefault();
        $('#api_key_page_filter').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterApiKey')).hide();
        loadTable();
    });
    $('#api_key_previous_page').on('click', function () { $('#api_key_page_filter').val(Math.max(1, (parseInt($('#api_key_page_filter').val(), 10) || 1) - 1)); loadTable(); });
    $('#api_key_next_page').on('click', function () { $('#api_key_page_filter').val((parseInt($('#api_key_page_filter').val(), 10) || 1) + 1); loadTable(); });

    // ---------- Form tambah dan edit ----------
    $('#ModalFormApiKey').on('show.bs.modal', function (event) {
        if ($(event.relatedTarget).hasClass('api-key-edit') || $(this).data('editing')) return;
        $('#FormApiKey')[0].reset();
        $('#form_id_api_key').val('');
        $('#api_key_status').val('1');
        $('#api_key_save_button').prop('disabled', false);
        $('#api_key_form_error').addClass('d-none').text('');
        $('#ModalFormApiKeyLabel').html('<i class="bi bi-key" aria-hidden="true"></i> Tambah API Key');
        $('#client_key').prop('required', true);
        generateClientId();
        generateClientKey();
    }).on('shown.bs.modal', function () { $(this).removeData('editing'); });
    $('#generate_client_id').on('click', generateClientId);
    $('#generate_client_key').on('click', generateClientKey);

    $(document).on('click', '.api-key-edit', function () {
        var id = $(this).data('id');
        $('#FormApiKey')[0].reset();
        $('#form_id_api_key').val(id);
        $('#client_key').prop('required', false).val('');
        $('#api_key_form_error').addClass('d-none').text('');
        $('#api_key_save_button').prop('disabled', true);
        $('#ModalFormApiKeyLabel').html('<i class="bi bi-key" aria-hidden="true"></i> Edit API Key');
        $('#ModalFormApiKey').data('editing', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFormApiKey')).show();
        requestDetail(id).done(function (response) {
            if (response.status !== 'success') {
                $('#api_key_form_error').removeClass('d-none').text(response.message || 'The API key details could not be loaded.');
                return;
            }
            var data = response.data;
            $('#api_name').val(data.api_name);
            $('#api_description').val(data.api_description);
            $('#client_id').val(data.client_id);
            $('#expired_duration').val(data.expired_duration);
            $('#api_key_status').val(String(data.status));
            $('#api_key_save_button').prop('disabled', false);
        }).fail(function () { $('#api_key_form_error').removeClass('d-none').text('The API key details could not be loaded.'); });
    });

    $('#FormApiKey').on('submit', function (event) {
        event.preventDefault();
        var button = $('#api_key_save_button');
        var oldLabel = button.html();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');
        $('#api_key_form_error').addClass('d-none').text('');
        $.ajax({ url: '_Page/ApiKey/ProsesSimpan.php', type: 'POST', data: new FormData(this), dataType: 'json', processData: false, contentType: false })
            .done(function (response) {
                if (response.status !== 'success') {
                    $('#api_key_form_error').removeClass('d-none').text(response.message || 'The API key could not be saved.');
                    return;
                }
                if (response.client_key) oneTimeKeys[response.id_api_key] = response.client_key;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFormApiKey')).hide();
                toastSuccess(response.message);
                loadTable();
                if (response.client_key) {
                    $('#api_key_detail_body').html('<div class="alert alert-info">Client Key baru ditampilkan satu kali. Salin dan simpan di tempat aman.</div>');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalDetailApiKey')).show();
                    requestDetail(response.id_api_key).done(function (detail) {
                        if (detail.status === 'success') renderDetail(detail.data, $('#api_key_detail_body'), true);
                    });
                }
            }).fail(function () { $('#api_key_form_error').removeClass('d-none').text('The API key could not be saved.'); })
            .always(function () { button.prop('disabled', false).html(oldLabel); });
    });

    // ---------- Detail dan salin kredensial ----------
    $(document).on('click', '.api-key-detail', function () {
        var id = $(this).data('id');
        var target = $('#api_key_detail_body').html('<div class="text-center text-muted">Memuat detail API Key...</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalDetailApiKey')).show();
        requestDetail(id).done(function (response) {
            if (response.status === 'success') renderDetail(response.data, target, true);
            else target.text(response.message || 'The API key details could not be loaded.');
        }).fail(function () { target.text('The API key details could not be loaded.'); });
    });
    $(document).on('click', '.api-key-copy', function () {
        var value = String($(this).attr('data-copy-value') || '');
        if (!value || !navigator.clipboard) return;
        navigator.clipboard.writeText(value).then(function () { toastSuccess('Nilai berhasil disalin.'); }).catch(function () { toastSuccess('Gagal menyalin nilai.'); });
    });

    // ---------- Konfirmasi dan proses hapus ----------
    $(document).on('click', '.api-key-delete', function () {
        var id = $(this).data('id');
        $('#delete_id_api_key').val(id);
        $('#delete_api_key_details').html('<div class="text-muted">Memuat detail API Key...</div>');
        $('#api_key_delete_error').addClass('d-none').text('');
        $('#api_key_delete_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusApiKey')).show();
        requestDetail(id).done(function (response) {
            if (response.status !== 'success') { $('#delete_api_key_details').text(response.message || 'The API key details could not be loaded.'); return; }
            renderDetail(response.data, $('#delete_api_key_details'), false);
            $('#api_key_delete_button').prop('disabled', false);
        }).fail(function () { $('#delete_api_key_details').text('The API key details could not be loaded.'); });
    });
    $('#FormHapusApiKey').on('submit', function (event) {
        event.preventDefault();
        var button = $('#api_key_delete_button').prop('disabled', true);
        $.ajax({ url: '_Page/ApiKey/ProsesHapus.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(function (response) {
                if (response.status !== 'success') { $('#api_key_delete_error').removeClass('d-none').text(response.message || 'The API key could not be deleted.'); button.prop('disabled', false); return; }
                delete oneTimeKeys[$('#delete_id_api_key').val()];
                bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusApiKey')).hide();
                toastSuccess(response.message); loadTable();
            }).fail(function () { $('#api_key_delete_error').removeClass('d-none').text('The API key could not be deleted.'); button.prop('disabled', false); });
    });
});

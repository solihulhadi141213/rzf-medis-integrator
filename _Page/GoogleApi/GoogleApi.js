$(document).ready(function () {
    // ---------- Fungsi bantuan dan muat tabel ----------
    function toastSuccess(message) {
        var element = document.getElementById('toastSuccess');
        if (!element || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(message || 'Pengaturan Google API berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(element, { delay: 2500 }).show();
    }

    function loadGoogleApi() {
        var target = $('#tabel_google_api');
        target.addClass('blur-loading');
        $.ajax({ type: 'POST', url: '_Page/GoogleApi/TabelGoogleApi.php', data: $('#FormFilterGoogleApi').serialize() })
            .done(function (html) {
                var rows = $('<div>').html(html).find('tr');
                var first = rows.first();
                var pages = parseInt(first.attr('data-page-count'), 10) || 0;
                var page = parseInt(first.attr('data-current-page'), 10) || 0;
                target.css('opacity', 0);
                setTimeout(function () {
                    target.html(rows).css('opacity', 1);
                    $('#google_api_page_info').text(page + ' / ' + pages);
                    if (page > 0) $('#google_api_page_filter').val(page);
                    $('#google_api_previous_page').prop('disabled', page <= 1);
                    $('#google_api_next_page').prop('disabled', page <= 0 || page >= pages);
                    setTimeout(function () { target.removeClass('blur-loading'); }, 200);
                }, 120);
            })
            .fail(function () {
                target.html('<tr><td colspan="5" class="text-center text-danger py-4">Data Google API gagal dimuat.</td></tr>').removeClass('blur-loading');
            });
    }

    function requestDetail(id) {
        return $.ajax({ type: 'POST', url: '_Page/GoogleApi/DetailGoogleApi.php', dataType: 'json', data: { id_setting_google: id } });
    }

    function detailTable(data) {
        var rows = [
            ['Environment', data.credential_env],
            ['Client ID', data.client_id],
            ['Client Secret', data.client_secret_set ? 'Tersimpan (nilai rahasia tidak ditampilkan)' : 'Belum diatur'],
            ['Status', Number(data.status) === 1 ? 'Aktif' : 'Tidak aktif']
        ];
        var table = $('<table class="table table-sm table-borderless mb-0"><tbody></tbody></table>');
        rows.forEach(function (item) {
            var row = $('<tr>');
            $('<th scope="row" class="text-nowrap pe-3">').text(item[0]).appendTo(row);
            $('<td class="text-break">').text(item[1] || '-').appendTo(row);
            table.find('tbody').append(row);
        });
        return table;
    }

    // ---------- Dropdown opsi dipindahkan agar tidak terpotong tabel ----------
    $(document).on('show.bs.dropdown', '.google-api-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('googleApiPlaceholder')) return;
        var placeholder = document.createComment('google-api-dropdown');
        menu.before(placeholder);
        menu.data('googleApiPlaceholder', placeholder);
        $('body').append(menu);
    }).on('hidden.bs.dropdown', '.google-api-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () { return !!$(this).data('googleApiPlaceholder'); }).first();
        var placeholder = menu.data('googleApiPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('googleApiPlaceholder');
    });

    // ---------- Filter dan paging ----------
    loadGoogleApi();
    $('#ModalFilterGoogleApi').on('shown.bs.modal', function () { $('#google_api_keyword').trigger('focus'); });
    $('#FormFilterGoogleApi').on('submit', function (event) {
        event.preventDefault();
        $('#google_api_page_filter').val('1');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFilterGoogleApi')).hide();
        loadGoogleApi();
    });
    $('#google_api_previous_page').on('click', function () { $('#google_api_page_filter').val(Math.max(1, (parseInt($('#google_api_page_filter').val(), 10) || 1) - 1)); loadGoogleApi(); });
    $('#google_api_next_page').on('click', function () { $('#google_api_page_filter').val((parseInt($('#google_api_page_filter').val(), 10) || 1) + 1); loadGoogleApi(); });

    // ---------- Form tambah dan edit ----------
    $('#ModalFormGoogleApi').on('show.bs.modal', function (event) {
        if ($(event.relatedTarget).hasClass('google-api-edit') || $(this).data('editing')) return;
        $('#FormGoogleApi')[0].reset();
        $('#google_api_id').val('');
        $('#google_api_status').val('0');
        $('#google_client_secret').prop('required', true);
        $('#google_client_secret_help').text('Client Secret disimpan pada server dan tidak ditampilkan kembali.');
        $('#google_api_form_error').addClass('d-none').text('');
        $('#google_api_save_button').prop('disabled', false);
        $('#ModalFormGoogleApiLabel').html('<i class="bi bi-google" aria-hidden="true"></i> Tambah Google API');
    }).on('shown.bs.modal', function () { $(this).removeData('editing'); });

    $(document).on('click', '.google-api-edit', function () {
        var id = $(this).data('id');
        $('#FormGoogleApi')[0].reset();
        $('#google_api_id').val(id);
        $('#google_client_secret').prop('required', false).val('');
        $('#google_client_secret_help').text('Kosongkan untuk mempertahankan Client Secret yang tersimpan.');
        $('#google_api_form_error').addClass('d-none').text('');
        $('#google_api_save_button').prop('disabled', true);
        $('#ModalFormGoogleApiLabel').html('<i class="bi bi-google" aria-hidden="true"></i> Edit Google API');
        $('#ModalFormGoogleApi').data('editing', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFormGoogleApi')).show();
        requestDetail(id).done(function (response) {
            if (response.status !== 'success') {
                $('#google_api_form_error').removeClass('d-none').text(response.message || 'The Google API details could not be loaded.');
                return;
            }
            $('#credential_env').val(response.data.credential_env);
            $('#google_client_id').val(response.data.client_id);
            $('#google_api_status').val(String(response.data.status));
            $('#google_api_save_button').prop('disabled', false);
        }).fail(function () { $('#google_api_form_error').removeClass('d-none').text('The Google API details could not be loaded.'); });
    });

    $('#FormGoogleApi').on('submit', function (event) {
        event.preventDefault();
        var button = $('#google_api_save_button');
        var oldLabel = button.html();
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');
        $('#google_api_form_error').addClass('d-none').text('');
        $.ajax({ url: '_Page/GoogleApi/ProsesSimpan.php', type: 'POST', data: new FormData(this), dataType: 'json', processData: false, contentType: false })
            .done(function (response) {
                if (response.status !== 'success') {
                    $('#google_api_form_error').removeClass('d-none').text(response.message || 'The Google API setting could not be saved.');
                    return;
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalFormGoogleApi')).hide();
                toastSuccess(response.message);
                loadGoogleApi();
            }).fail(function () { $('#google_api_form_error').removeClass('d-none').text('The Google API setting could not be saved.'); })
            .always(function () { button.prop('disabled', false).html(oldLabel); });
    });

    // ---------- Detail konfigurasi ----------
    $(document).on('click', '.google-api-detail', function () {
        var target = $('#google_api_detail_body').html('<div class="text-center text-muted">Memuat data...</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalDetailGoogleApi')).show();
        requestDetail($(this).data('id')).done(function (response) {
            if (response.status === 'success') target.empty().append(detailTable(response.data));
            else target.text(response.message || 'The Google API details could not be loaded.');
        }).fail(function () { target.text('The Google API details could not be loaded.'); });
    });

    // ---------- Konfirmasi dan proses hapus ----------
    $(document).on('click', '.google-api-delete', function () {
        $('#delete_google_api_id').val($(this).data('id'));
        $('#delete_google_api_detail').html('<div class="text-muted">Memuat data...</div>');
        $('#google_api_delete_error').addClass('d-none').text('');
        $('#google_api_delete_button').prop('disabled', true);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusGoogleApi')).show();
        requestDetail($(this).data('id')).done(function (response) {
            if (response.status === 'success') {
                $('#delete_google_api_detail').empty().append(detailTable(response.data));
                $('#google_api_delete_button').prop('disabled', false);
            } else $('#delete_google_api_detail').text(response.message || 'The Google API details could not be loaded.');
        }).fail(function () { $('#delete_google_api_detail').text('The Google API details could not be loaded.'); });
    });
    $('#FormHapusGoogleApi').on('submit', function (event) {
        event.preventDefault();
        var button = $('#google_api_delete_button').prop('disabled', true);
        $.ajax({ url: '_Page/GoogleApi/ProsesHapus.php', type: 'POST', data: $(this).serialize(), dataType: 'json' })
            .done(function (response) {
                if (response.status !== 'success') { $('#google_api_delete_error').removeClass('d-none').text(response.message || 'The Google API setting could not be deleted.'); button.prop('disabled', false); return; }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('ModalHapusGoogleApi')).hide();
                toastSuccess(response.message);
                loadGoogleApi();
            }).fail(function () { $('#google_api_delete_error').removeClass('d-none').text('The Google API setting could not be deleted.'); button.prop('disabled', false); });
    });
});

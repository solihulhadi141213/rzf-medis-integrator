$(document).ready(function() {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================

    function tampilkanToastSukses(pesan) {
        var toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) return;
        $('#toastMessage').text(pesan || 'Data referensi tindakan berhasil diperbarui.');
        window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 2500 }).show();
    }

    function TabelProcedure() {
        var ProsesFilter = $('#ProsesFilter').serialize();
        let target = $('#tabel_procedure');
        target.addClass('blur-loading');
        $.ajax({
            type   : 'POST',
            url    : '_Page/Procedure/TabelProcedure.php',
            data   : ProsesFilter,
            success: function(data) {
                let wrapper     = $('<div>').html(data);
                let rowHtml     = wrapper.find('tr');
                let firstRow    = rowHtml.first();
                let pageCount   = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                if (isNaN(pageCount)) { pageCount = 0; }
                if (isNaN(currentPage)) { currentPage = 0; }
                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rowHtml).addClass('blur-loading').css('opacity', '1');
                    $('#page_info').html(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) { $('#page_filter').val(currentPage); }
                    $('#previous_page').prop('disabled', currentPage <= 1);
                    $('#next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () { target.removeClass('blur-loading'); }, 200);
                }, 150);
            }
        });
    }

    function procedureSelect2Ajax(url) {
        return {
            url: url,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return { keyword: params.term || '', page: params.page || 1 };
            },
            processResults: function (data, params) {
                params.page = params.page || 1;
                return { results: data.results, pagination: { more: data.pagination.more } };
            },
            cache: true
        };
    }

    function initializeCategorySelect2($select, $dropdownParent, fields, lockReferenceFields) {
        var $metadataFields = fields.code.add(fields.display).add(fields.system);
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $dropdownParent,
            placeholder: 'Pilih atau ketik kategori tindakan...',
            allowClear: true,
            tags: true,
            createTag: function (params) {
                var term = (params.term || '').trim();
                if (!term) return null;
                return { id: term, text: term, newTag: true };
            },
            templateResult: function (data) {
                return data.newTag ? 'Tambah kategori baru: ' + data.text : data.text;
            },
            ajax: procedureSelect2Ajax('_Page/Procedure/Select2Categories.php')
        }).on('select2:select', function (e) {
            var data = e.params.data;
            if (lockReferenceFields) {
                $metadataFields.prop('readonly', data.newTag !== true);
            }
            fields.code.val(data.category_code || '');
            fields.display.val(data.category_display || '');
            fields.system.val(data.category_system || '');
        }).on('select2:clear', function () {
            $metadataFields.val('');
            if (lockReferenceFields) {
                $metadataFields.prop('readonly', true);
            }
        });
    }

    function initializeBodySiteSelect2($select, $dropdownParent, fields) {
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $dropdownParent,
            placeholder: 'Pilih lokasi tubuh...',
            allowClear: false,
            ajax: procedureSelect2Ajax('_Page/Procedure/Select2BodySites.php')
        }).on('select2:select', function (e) {
            var data = e.params.data;
            fields.code.val(data.body_site_code || '');
            fields.display.val(data.body_site_display || '');
            fields.system.val(data.body_site_system || '');
        });
    }

    function initializeIcd9Select2($select, $dropdownParent, fields) {
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: $dropdownParent,
            placeholder: 'Pilih deskripsi ICD9...',
            allowClear: false,
            ajax: procedureSelect2Ajax('_Page/Procedure/Select2Icd9.php')
        }).on('select2:select', function (e) {
            var data = e.params.data;
            fields.code.val(data.icd9_code || '');
            fields.description.val(data.icd9_description || data.text || '');
        });
    }

    function initializeProcedureEditSelect2() {
        var $form = $('#FormEdit');
        initializeCategorySelect2(
            $form.find('#procedureCategoryName_edit'),
            $form.find('#procedureCategorySelect2_edit'),
            {
                code: $form.find('#procedureCategoryCode_edit'),
                display: $form.find('#procedureCategoryDipsplay_edit'),
                system: $form.find('#procedureCategorySystem_edit')
            },
            false
        );
        initializeBodySiteSelect2(
            $form.find('#bodySiteName_edit'),
            $form.find('#bodySiteSelect2_edit'),
            {
                code: $form.find('#bodySiteCode_edit'),
                display: $form.find('#bodySiteDisplay_edit'),
                system: $form.find('#bodySiteSystem_edit')
            }
        );
        initializeIcd9Select2(
            $form.find('#icd9Description_edit'),
            $form.find('#icd9Select2_edit'),
            {
                code: $form.find('#icd9Code_edit'),
                description: $form.find('#icd9DescriptionValue_edit')
            }
        );
    }

    $(document).on('show.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('procedureDropdownPlaceholder')) return;
        var placeholder = document.createComment('procedure-dropdown-menu');
        menu.before(placeholder);
        menu.data('procedureDropdownPlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '.app-table-wrap .dropdown', function () {
        var menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('procedureDropdownPlaceholder');
        }).first();
        var placeholder = menu.data('procedureDropdownPlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('procedureDropdownPlaceholder');
    });

    TabelProcedure();

    $(document).on('click', '#next_page', function() {
        var page_now = parseInt($('#page_filter').val(), 10);
        var next_page = page_now + 1;
        $('#page_filter').val(next_page);
        TabelProcedure();
    });
    $(document).on('click', '#previous_page', function() {
        var page_now = parseInt($('#page_filter').val(), 10);
        var next_page = page_now - 1;
        $('#page_filter').val(next_page);
        TabelProcedure();
    });

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword_form').focus();
    });

    $('#keyword_by').change(function(){
        var keyword_by = $('#keyword_by').val();
        $.ajax({
            type  : 'POST',
            url   : '_Page/Procedure/FormFilter.php',
            data  : {keyword_by: keyword_by},
            success: function(data){
                $('#FormFilter').html(data);
            }
        });
    });

    $('#ProsesFilter').submit(function(e){
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelProcedure();
    });

    // ==============================
    // EKSPOR DATA REFERENSI TINDAKAN
    // ==============================
    $('#ModalExport').on('show.bs.modal', function () {
        var ProsesFilter = $('#ProsesFilter').serialize();
        $.ajax({
            type  : 'POST',
            url   : '_Page/Procedure/TabelProcedure.php',
            data  : ProsesFilter,
            success: function (data) {
                let wrapper = $('<div>').html(data);
                let firstRow = wrapper.find('tr').first();
                let pageCount = firstRow.attr('data-page-count') ? parseInt(firstRow.attr('data-page-count'), 10) : 0;
                if (isNaN(pageCount)) { pageCount = 0; }
                var limit = parseInt($('#batas').val(), 10) || 10;
                var totalRows = pageCount * limit;
                $('#export_total_rows_procedure').text(totalRows);
            },
            error: function () {
                $('#export_total_rows_procedure').text('0');
            }
        });
    });

    $(document).on('click', '#ButtonExportConfirm', function (e) {
        e.preventDefault();
        var filterParams = $('#ProsesFilter').serializeArray();
        var url = '_Page/Procedure/ProsesExport.php?';
        var params = {};
        $(filterParams).each(function () {
            params[this.name] = this.value;
        });
        if (!params['OrderBy']) params['OrderBy'] = 'procedureReferenceId';
        if (!params['ShortBy']) params['ShortBy'] = 'DESC';
        if (!params['keyword_by']) params['keyword_by'] = '';
        if (!params['keyword']) params['keyword'] = '';
        var queryString = $.param(params);
        window.open(url + queryString, '_blank');
        $('#ModalExport').modal('hide');
    });
    // ==============================
    // MODAL IMPOR: RESET NOTIFIKASI DAN FILE SAAT DIBUKA
    // ==============================
    $('#ModalImport').on('shown.bs.modal', function () {
        $('#NotifikasiImport').html('');
        $('#file_procedure').val('');
        $('#dropzoneTextProcedure').text('Seret file Excel ke sini atau klik untuk memilih');
        $('#dropzoneProcedure').removeClass('drag-over');
    });
    // ==============================
    // SELECT2: Kategori Tindakan
    // ==============================
    var categoryMetadataFields = $('#procedureCategoryCode, #procedureCategoryDipsplay, #procedureCategorySystem');
    initializeCategorySelect2(
        $('#procedureCategoryName'),
        $('#procedureCategorySelect2'),
        {
            code: $('#procedureCategoryCode'),
            display: $('#procedureCategoryDipsplay'),
            system: $('#procedureCategorySystem')
        },
        true
    );

    // ==============================
    // SELECT2: Body Site
    // ==============================
    initializeBodySiteSelect2(
        $('#bodySiteName'),
        $('#bodySiteSelect2'),
        {
            code: $('#bodySiteCode'),
            display: $('#bodySiteDisplay'),
            system: $('#bodySiteSystem')
        }
    );

    // ==============================
    // SELECT2: ICD9
    // ==============================
    initializeIcd9Select2(
        $('#icd9Description'),
        $('#icd9Select2'),
        {
            code: $('#icd9Code'),
            description: $('#icd9DescriptionValue')
        }
    );
    // ==============================
    // TAMBAH REFERENSI TINDAKAN
    // ==============================

    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#procedureCategoryName').focus();
    });

    $(document).on('submit', '#ProsesTambah', function (e) {
        e.preventDefault();
        let button     = $('#ButtonTambah');
        let modal      = $('#ModalTambah');
        let notifikasi = $('#NotifikasiTambah');
        let buttonText = button.html();
        let formData   = new FormData(this);
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : '_Page/Procedure/ProsesTambah.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    notifikasi.html('');
                    $('#ProsesTambah')[0].reset();
                    $('#procedureCategoryName').val(null).trigger('change');
                    $('#bodySiteName').val(null).trigger('change');
                    $('#icd9Description').val(null).trigger('change');
                    categoryMetadataFields.val('').prop('readonly', true);
                    $('#bodySiteCode').val('');
                    $('#bodySiteDisplay').val('');
                    $('#bodySiteSystem').val('');
                    $('#icd9Code').val('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi tindakan berhasil ditambahkan.');
                    $('#ProsesFilter')[0].reset();
                    $('#page_filter').val(1);
                    TabelProcedure();
                } else {
                    notifikasi.html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger"><small>Terjadi kesalahan pada server.</small></div>');
            }
        });
    });
    // DETAIL
    $(document).on('click', '.modal_detail', function () {
        var procedureReferenceId = $(this).data('id');
        $('#ModalDetail').modal('show');
        $('#FormDetail').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Procedure/FormDetail.php',
            data  : {procedureReferenceId: procedureReferenceId},
            success: function(data){ $('#FormDetail').html(data); },
            error: function() { $('#FormDetail').html('<div class="alert alert-danger">Gagal memuat detail data.</div>'); }
        });
    });

    // EDIT
    $(document).on('click', '.modal_edit', function () {
        var procedureReferenceId = $(this).data('id');
        $('#ModalEdit').modal('show');
        $('#NotifikasiEdit').html('');
        $('#FormEdit').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Procedure/FormEdit.php',
            data  : {procedureReferenceId: procedureReferenceId},
            success: function(data){
                $('#FormEdit').html(data);
                initializeProcedureEditSelect2();
            },
            error: function() { $('#FormEdit').html('<div class="alert alert-danger">Gagal memuat form edit.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesEdit', function (e) {
        e.preventDefault();
        let button     = $('#ButtonEdit');
        let modal      = $('#ModalEdit');
        let notifikasi = $('#NotifikasiEdit');
        let buttonText = button.html();
        let formData   = new FormData(this);
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : '_Page/Procedure/ProsesEdit.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    notifikasi.html('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi tindakan berhasil diperbarui.');
                    TabelProcedure();
                } else {
                    notifikasi.html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger"><small>Terjadi kesalahan pada server.</small></div>');
            }
        });
    });
    // HAPUS
    $(document).on('click', '.modal_hapus', function () {
        var procedureReferenceId = $(this).data('id');
        $('#ModalHapus').modal('show');
        $('#NotifikasiHapus').html('');
        $('#FormHapus').html('Loading...');
        $.ajax({
            type  : 'POST',
            url   : '_Page/Procedure/FormHapus.php',
            data  : {procedureReferenceId: procedureReferenceId},
            success: function(data){ $('#FormHapus').html(data); },
            error: function() { $('#FormHapus').html('<div class="alert alert-danger">Gagal memuat form hapus.</div>'); }
        });
    });

    $(document).on('submit', '#ProsesHapus', function (e) {
        e.preventDefault();
        let button     = $('#ButtonHapus');
        let modal      = $('#ModalHapus');
        let notifikasi = $('#NotifikasiHapus');
        let buttonText = button.html();
        let formData   = new FormData(this);
        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');
        $.ajax({
            url        : '_Page/Procedure/ProsesHapus.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    notifikasi.html('');
                    modal.modal('hide');
                    tampilkanToastSukses(response.message || 'Referensi tindakan berhasil dihapus.');
                    TabelProcedure();
                } else {
                    notifikasi.html('<div class="alert alert-danger"><small>' + response.message + '</small></div>');
                }
            },
            error: function () {
                button.prop('disabled', false).html(buttonText);
                notifikasi.html('<div class="alert alert-danger"><small>Terjadi kesalahan pada server.</small></div>');
            }
        });
    });

    // ==============================
    // DROPZONE IMPOR REFERENSI TINDAKAN
    // ==============================
    (function () {
        var dropzone = document.getElementById('dropzoneProcedure');
        var fileInput = document.getElementById('file_procedure');
        var dropzoneText = document.getElementById('dropzoneTextProcedure');

        if (!dropzone || !fileInput || !dropzoneText) return;

        dropzone.addEventListener('click', function () {
            fileInput.click();
        });

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('drag-over');
        });

        dropzone.addEventListener('dragleave', function (e) {
            e.preventDefault();
            dropzone.classList.remove('drag-over');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('drag-over');
            var files = e.dataTransfer.files;
            if (files.length) {
                var dt = new DataTransfer();
                dt.items.add(files[0]);
                fileInput.files = dt.files;
                dropzoneText.textContent = files[0].name;
            }
        });

        fileInput.addEventListener('change', function () {
            if (this.files.length) {
                dropzoneText.textContent = this.files[0].name;
            } else {
                dropzoneText.textContent = 'Seret file Excel ke sini atau klik untuk memilih';
            }
        });
    })();

    // ==============================
    // SUBMIT IMPOR REFERENSI TINDAKAN
    // ==============================
    $(document).on('submit', '#ProsesImport', function (e) {
        e.preventDefault();
        let button     = $('#ButtonImportConfirm');
        let notifikasi = $('#NotifikasiImport');
        let buttonText = button.html();
        let formData   = new FormData(this);

        notifikasi.html('');
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

        $.ajax({
            url        : '_Page/Procedure/ProsesImport.php',
            type       : 'POST',
            data       : formData,
            dataType   : 'json',
            processData: false,
            contentType: false,
            success: function (response) {
                button.prop('disabled', false).html(buttonText);
                if (response.status === 'success') {
                    let summary = response.summary || { success: 0, failed: 0 };
                    let alertClass = summary.failed > 0 ? 'alert-warning' : 'alert-success';

                    notifikasi.append('<div class="alert ' + alertClass + ' mb-2">' + response.message + '</div>');

                    if (response.results && response.results.length > 0) {
                        let resultTable = $('<div class="table-responsive mt-2"><table class="table table-sm mb-0"><thead><tr><th style="width:50px">Baris</th><th style="width:80px">Status</th><th>Keterangan</th></tr></thead><tbody></tbody></table></div>');
                        (response.results).forEach(function (result) {
                            let isSuccess = result.status === 'success';
                            let row = $('<tr>');
                            row.append('<td>' + result.row + '</td>');
                            row.append('<td class="' + (isSuccess ? 'text-success' : 'text-danger') + '">' + (isSuccess ? 'Berhasil' : 'Gagal') + '</td>');
                            row.append('<td>' + (result.message || '-') + '</td>');
                            resultTable.find('tbody').append(row);
                        });
                        notifikasi.append(resultTable);
                    }

                    $('#ProsesImport')[0].reset();
                    $('#dropzoneTextProcedure').text('Seret file Excel ke sini atau klik untuk memilih');

                    TabelProcedure();
                } else {
                    notifikasi.html('<div class="alert alert-danger mb-0">' + (response.message || 'Import gagal.') + '</div>');
                }
            },
            error: function (xhr) {
                button.prop('disabled', false).html(buttonText);
                var message = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : (xhr.status === 0 ? 'Tidak dapat menghubungi server.' : 'Server mengembalikan respons import yang tidak valid.');
                notifikasi.empty().append(
                    $('<div class="alert alert-danger mb-0">').text(message)
                );
            }
        });
    });
});
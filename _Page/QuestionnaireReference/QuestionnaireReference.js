$(document).ready(function () {
    // ====================================================================
    // FUNCTION BLOCK
    // ====================================================================
    const BASE_URL = '_Page/QuestionnaireReference/';
    const LOADING_BUTTON = '<span class="spinner-border spinner-border-sm me-1"></span> Loading...';
    const DROPZONE_TEXT = 'Seret file Excel ke sini atau klik untuk memilih';
    const MAX_IMPORT_BYTES = 2 * 1024 * 1024;

    // Tampilkan notifikasi Bootstrap Toast dari index.php.
    function tampilkanToastSukses(pesan) {
        const toastElement = document.getElementById('toastSuccess');
        if (!toastElement || !window.bootstrap || !window.bootstrap.Toast) {
            return;
        }
        $(toastElement).addClass('text-bg-success').removeClass('text-bg-warning');
        $('#toastMessage').text(pesan || 'Data referensi kuesioner berhasil diperbarui.');
        const existing = window.bootstrap.Toast.getInstance(toastElement);
        if (existing) {
            existing.dispose();
        }
        new window.bootstrap.Toast(toastElement, { delay: 2500 }).show();
    }

    // Tampilkan alert aman (teks).
    function tampilkanAlert(container, pesan, kelas) {
        container.empty().append(
            $('<div>').addClass('alert mb-0 ' + (kelas || 'alert-danger')).append($('<small>').text(pesan || 'Terjadi kesalahan pada server.'))
        );
    }

    // Kirim data proses berbasis JSON dengan pola tombol loading dan notifikasi yang konsisten.
    function kirimForm(options) {
        const button = options.button;
        const buttonText = button.html();
        options.notifikasi.empty();
        button.prop('disabled', true).html(LOADING_BUTTON);

        $.ajax({
            url: BASE_URL + options.url,
            type: 'POST',
            data: options.data,
            dataType: 'json',
            processData: !(options.data instanceof FormData),
            contentType: options.data instanceof FormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
            success: function (response) {
                if (response.status === 'success') {
                    options.onSuccess(response);
                } else {
                    tampilkanAlert(options.notifikasi, response.message);
                }
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                tampilkanAlert(options.notifikasi, json.message || 'Terjadi kesalahan pada server.');
            },
            complete: function () {
                button.html(buttonText);
                if (typeof options.onComplete === 'function') {
                    options.onComplete();
                } else {
                    button.prop('disabled', false);
                }
            }
        });
    }

    // Muat fragmen HTML ke dalam container dengan penanganan gagal.
    function muatFragmen(container, url, data, pesanGagal, onDone) {
        container.html('<div class="text-muted py-2">Memuat data...</div>');
        $.ajax({
            type: 'POST',
            url: BASE_URL + url,
            data: data,
            success: function (html) {
                container.html(html);
                if (typeof onDone === 'function') {
                    onDone();
                }
            },
            error: function (xhr) {
                if (xhr && typeof xhr.responseText === 'string' && xhr.responseText.indexOf('alert') !== -1) {
                    container.html(xhr.responseText);
                } else {
                    tampilkanAlert(container, pesanGagal);
                }
            }
        });
    }

    // Muat ulang tabel referensi kuesioner beserta metadata paginasi.
    function TabelQuestionnaireReference() {
        const target = $('#tabel_questionnaire_reference');
        target.addClass('blur-loading');

        $.ajax({
            type: 'POST',
            url: BASE_URL + 'TabelQuestionnaireReference.php',
            data: $('#ProsesFilter').serialize(),
            success: function (data) {
                const rowHtml = $('<div>').html(data).find('tr');
                const firstRow = rowHtml.first();
                let pageCount = parseInt(firstRow.attr('data-page-count'), 10);
                let currentPage = parseInt(firstRow.attr('data-current-page'), 10);
                if (isNaN(pageCount)) {
                    pageCount = 0;
                }
                if (isNaN(currentPage)) {
                    currentPage = 0;
                }

                target.css('opacity', '0');
                setTimeout(function () {
                    target.html(rowHtml).css('opacity', '1');
                    $('#page_info').text(currentPage + ' / ' + pageCount);
                    if (currentPage > 0) {
                        $('#page_filter').val(currentPage);
                    }
                    $('#previous_page').prop('disabled', currentPage <= 1);
                    $('#next_page').prop('disabled', currentPage <= 0 || currentPage >= pageCount);
                    setTimeout(function () {
                        target.removeClass('blur-loading');
                    }, 200);
                }, 150);
            },
            error: function () {
                target.removeClass('blur-loading').html('<tr><td colspan="8" class="text-center text-danger">Gagal memuat data referensi kuesioner.</td></tr>');
            }
        });
    }

    // Tampilkan field sesuai sumber kuesioner: Kemenkes (kode + URL) atau Internal (kode otomatis).
    function aturSumber($form) {
        const $source = $form.find('.qn-ref-source');
        if (!$source.length) {
            return;
        }
        const kemenkes = $source.val() === 'Kemenkes';
        $form.find('.qn-ref-kemenkes-only').toggleClass('d-none', !kemenkes);
        $form.find('.qn-ref-internal-only').toggleClass('d-none', kemenkes);
        $form.find('.qn-ref-code, .qn-ref-url').prop('required', kemenkes);
    }

    // Reset dropzone import ke kondisi awal.
    function resetDropzone() {
        $('#file_questionnaire_reference').val('');
        $('#DropzoneTextQuestionnaireReference').text(DROPZONE_TEXT);
        $('#DropzoneQuestionnaireReference').removeClass('drag-over');
    }

    // Pilih file import (dari klik atau seret) dan tampilkan namanya.
    function pilihFileImport(file) {
        const notifikasi = $('#NotifikasiImport');
        notifikasi.empty();
        if (!file) {
            resetDropzone();
            return;
        }
        if (file.size > MAX_IMPORT_BYTES) {
            resetDropzone();
            tampilkanAlert(notifikasi, 'Ukuran file melebihi 2 MB. Bagi (split) data menjadi beberapa file.');
            return;
        }
        $('#DropzoneTextQuestionnaireReference').text(file.name);
    }

    // ---------- Kelola Pertanyaan ----------

    // Tampilkan daftar pertanyaan kuesioner aktif (form pertanyaan disembunyikan).
    function muatDaftarPertanyaan() {
        const questionnaireId = $('#qn_ref_questionnaire_id').val();
        $('#FormPertanyaan').addClass('d-none').empty();
        $('#ListPertanyaan').removeClass('d-none');
        muatFragmen($('#ListPertanyaan'), 'ListPertanyaanQuestionnaireReference.php', { id_questionnaire: questionnaireId }, 'Gagal memuat daftar pertanyaan.');
    }

    // Tampilkan form pertanyaan (tambah/edit/hapus) menggantikan daftar.
    function bukaFormPertanyaan(data) {
        data.id_questionnaire = $('#qn_ref_questionnaire_id').val();
        $('#ListPertanyaan').addClass('d-none');
        const $form = $('#FormPertanyaan').removeClass('d-none');
        muatFragmen($form, 'FormPertanyaanQuestionnaireReference.php', data, 'Gagal memuat form pertanyaan.', function () {
            aturTipePertanyaan();
            $('#ModalPertanyaan .modal-body').scrollTop(0);
        });
    }

    // Tampilkan field tambahan sesuai tipe pertanyaan (panjang maksimal, resource, satuan, pilihan).
    function aturTipePertanyaan() {
        const $wrap = $('#FormPertanyaan .qn-ref-item-form');
        if (!$wrap.length) {
            return;
        }
        const tipe = $wrap.find('[name="itemType"]').filter(function () {
            return !$(this).prop('disabled');
        }).first().val() || '';
        $wrap.find('.qn-ref-when-type').each(function () {
            const tipeDiizinkan = String($(this).attr('data-types') || '').split(' ');
            $(this).toggleClass('d-none', tipeDiizinkan.indexOf(tipe) === -1);
        });
        $wrap.find('.qn-ref-when-answer').toggleClass('d-none', tipe === 'group' || tipe === 'display');
        if ((tipe === 'choice' || tipe === 'open-choice') && !$wrap.find('.qn-ref-option-row').length) {
            tambahBarisPilihan();
        }
    }

    // Tambah satu baris pilihan jawaban kosong.
    function tambahBarisPilihan() {
        const $button = $('#FormPertanyaan .qn-ref-option-add');
        const index = parseInt($button.attr('data-next-index'), 10) || 0;
        $button.attr('data-next-index', index + 1);
        const name = function (field) {
            return 'options[' + index + '][' + field + ']';
        };
        const $row = $('<div>').addClass('row g-2 mb-2 qn-ref-option-row').append(
            $('<input>').attr({ type: 'hidden', name: name('id'), value: '' }),
            $('<div>').addClass('col-md-3').append($('<input>').addClass('form-control form-control-sm').attr({ type: 'url', name: name('system'), maxlength: 255, placeholder: 'System (opsional)', 'aria-label': 'System' })),
            $('<div>').addClass('col-md-2').append($('<input>').addClass('form-control form-control-sm').attr({ type: 'text', name: name('code'), maxlength: 100, placeholder: 'Kode', 'aria-label': 'Kode' })),
            $('<div>').addClass('col-md-3').append($('<input>').addClass('form-control form-control-sm').attr({ type: 'text', name: name('display'), maxlength: 255, placeholder: 'Display', 'aria-label': 'Display' })),
            $('<div>').addClass('col-md-2').append($('<input>').addClass('form-control form-control-sm').attr({ type: 'text', name: name('label'), maxlength: 255, placeholder: 'Label', 'aria-label': 'Label' })),
            $('<div>').addClass('col-md-1').append($('<input>').addClass('form-control form-control-sm').attr({ type: 'number', name: name('sortOrder'), min: 0, max: 100000, value: $('#FormPertanyaan .qn-ref-option-row').length + 1, 'aria-label': 'Urutan' })),
            $('<div>').addClass('col-md-1 d-grid').append(
                $('<button>').addClass('btn btn-sm btn-outline-danger qn-ref-option-remove').attr({ type: 'button', 'aria-label': 'Hapus pilihan' }).append($('<i>').addClass('bi bi-x-lg').attr('aria-hidden', 'true'))
            )
        );
        $('#FormPertanyaan .qn-ref-options').append($row);
    }

    // ====================================================================
    // DROPDOWN OPSI TABEL (dipindah ke body agar tidak terpotong tabel)
    // ====================================================================
    $(document).on('show.bs.dropdown', '#tabel_questionnaire_reference .dropdown', function () {
        const menu = $(this).children('.dropdown-menu').first();
        if (!menu.length || menu.data('questionnaireReferencePlaceholder')) {
            return;
        }
        const placeholder = document.createComment('questionnaire-reference-dropdown-menu');
        menu.before(placeholder);
        menu.data('questionnaireReferencePlaceholder', placeholder);
        $('body').append(menu);
    });

    $(document).on('hidden.bs.dropdown', '#tabel_questionnaire_reference .dropdown', function () {
        const menu = $('body > .dropdown-menu').filter(function () {
            return $(this).data('questionnaireReferencePlaceholder');
        }).first();
        const placeholder = menu.data('questionnaireReferencePlaceholder');
        if (placeholder && placeholder.parentNode) {
            placeholder.parentNode.insertBefore(menu[0], placeholder);
            placeholder.parentNode.removeChild(placeholder);
        }
        menu.removeData('questionnaireReferencePlaceholder');
    });

    // ====================================================================
    // TABEL, FILTER, PAGING
    // ====================================================================
    TabelQuestionnaireReference();

    $('#next_page').on('click', function () {
        $('#page_filter').val((parseInt($('#page_filter').val(), 10) || 1) + 1);
        TabelQuestionnaireReference();
    });

    $('#previous_page').on('click', function () {
        $('#page_filter').val(Math.max(1, (parseInt($('#page_filter').val(), 10) || 1) - 1));
        TabelQuestionnaireReference();
    });

    $('#ModalFilter').on('shown.bs.modal', function () {
        $('#keyword').trigger('focus');
    });

    $('#ProsesFilter').on('submit', function (e) {
        e.preventDefault();
        $('#page_filter').val('1');
        $('#ModalFilter').modal('hide');
        TabelQuestionnaireReference();
    });

    // ====================================================================
    // FORM KUESIONER (TAMBAH & EDIT)
    // ====================================================================

    // Ganti sumber: tampilkan field Kemenkes atau Internal
    $(document).on('change', '.qn-ref-form .qn-ref-source', function () {
        aturSumber($(this).closest('.qn-ref-form'));
    });

    // Ketik kode Kemenkes: isi URL kanonik otomatis selama URL masih kosong atau masih mengikuti kode sebelumnya
    $(document).on('input', '.qn-ref-form .qn-ref-code', function () {
        const $form = $(this).closest('.qn-ref-form');
        const $url = $form.find('.qn-ref-url');
        const prefix = $url.attr('data-prefix') || '';
        const previous = $(this).data('previousCode') || '';
        const current = String($(this).val() || '').trim();
        if ($url.val() === '' || $url.val() === prefix + previous) {
            $url.val(current !== '' ? prefix + current : '');
        }
        $(this).data('previousCode', current);
    });

    // ====================================================================
    // EXPORT
    // ====================================================================
    $('#ModalExport').on('show.bs.modal', function () {
        $('#ExportTotalQuestionnaireReference').text('...');
        $('#ExportItemQuestionnaireReference').text('');
        $('#NotifikasiExport').empty();
        $('#ButtonExport').prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: BASE_URL + 'CountExport.php',
            dataType: 'json',
            success: function (response) {
                const total = response && response.status === 'success' ? parseInt(response.total, 10) || 0 : 0;
                const items = response && response.status === 'success' ? parseInt(response.items, 10) || 0 : 0;
                $('#ExportTotalQuestionnaireReference').text(total.toLocaleString('id-ID'));
                $('#ExportItemQuestionnaireReference').text(items.toLocaleString('id-ID') + ' pertanyaan');
                $('#ButtonExport').prop('disabled', total < 1);
                if (total < 1) {
                    tampilkanAlert($('#NotifikasiExport'), 'Belum ada data untuk diekspor.', 'alert-secondary');
                }
            },
            error: function (xhr) {
                const json = xhr && xhr.responseJSON ? xhr.responseJSON : {};
                $('#ExportTotalQuestionnaireReference').text('0');
                tampilkanAlert($('#NotifikasiExport'), json.message || 'Jumlah data tidak dapat dihitung.');
            }
        });
    });

    $('#ButtonExport').on('click', function () {
        window.open(BASE_URL + 'ProsesExportQuestionnaireReference.php', '_blank');
        $('#ModalExport').modal('hide');
    });

    // ====================================================================
    // IMPORT
    // ====================================================================
    $('#ModalImport').on('show.bs.modal', function () {
        $('#NotifikasiImport').empty();
        resetDropzone();
    });

    $('#DropzoneQuestionnaireReference').on('click', function () {
        $('#file_questionnaire_reference').trigger('click');
    }).on('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $('#file_questionnaire_reference').trigger('click');
        }
    }).on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('drag-over');
    }).on('dragleave', function (e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
    }).on('drop', function (e) {
        e.preventDefault();
        $(this).removeClass('drag-over');
        const files = e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.files : null;
        if (files && files.length) {
            const transfer = new DataTransfer();
            transfer.items.add(files[0]);
            document.getElementById('file_questionnaire_reference').files = transfer.files;
            pilihFileImport(files[0]);
        }
    });

    $('#file_questionnaire_reference').on('change', function () {
        pilihFileImport(this.files && this.files.length ? this.files[0] : null);
    });

    $('#ProsesImport').on('submit', function (e) {
        e.preventDefault();
        const notifikasi = $('#NotifikasiImport');
        const fileInput = document.getElementById('file_questionnaire_reference');
        if (!fileInput.files || !fileInput.files.length) {
            tampilkanAlert(notifikasi, 'Pilih file Excel terlebih dahulu.');
            return;
        }
        kirimForm({
            url: 'ProsesImportQuestionnaireReference.php',
            data: new FormData(this),
            button: $('#ButtonImport'),
            notifikasi: notifikasi,
            onSuccess: function (response) {
                const summary = response.summary || { success: 0, failed: 0 };
                notifikasi.empty().append(
                    $('<div>').addClass('alert mb-2 ' + (summary.failed > 0 ? 'alert-warning' : 'alert-success')).append($('<small>').text(response.message))
                );
                if (Array.isArray(response.results) && response.results.length) {
                    const tbody = $('<tbody>');
                    response.results.forEach(function (result) {
                        const berhasil = result.status === 'success';
                        tbody.append(
                            $('<tr>').append(
                                $('<td>').addClass('text-center').text(result.row),
                                $('<td>').text(result.name || '-'),
                                $('<td>').addClass(berhasil ? 'text-success' : 'text-danger').text(berhasil ? 'Berhasil' : 'Gagal'),
                                $('<td>').text(result.message || '-')
                            )
                        );
                    });
                    notifikasi.append(
                        $('<div>').addClass('table-responsive').append(
                            $('<table>').addClass('table table-sm mb-0 small').append(
                                '<thead><tr><th class="text-center">Baris</th><th>Kuesioner</th><th>Status</th><th>Keterangan</th></tr></thead>',
                                tbody
                            )
                        )
                    );
                }
                resetDropzone();
                if (summary.success > 0) {
                    $('#page_filter').val('1');
                    TabelQuestionnaireReference();
                }
            }
        });
    });

    // ====================================================================
    // TAMBAH
    // ====================================================================
    $('#ModalTambah').on('show.bs.modal', function () {
        $('#NotifikasiTambah').empty();
        aturSumber($('#ProsesTambah'));
    });

    $('#ModalTambah').on('shown.bs.modal', function () {
        $('#questionnaireTitle_tambah').trigger('focus');
    });

    $('#ProsesTambah').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        kirimForm({
            url: 'ProsesTambahQuestionnaireReference.php',
            data: new FormData(form),
            button: $('#ButtonTambah'),
            notifikasi: $('#NotifikasiTambah'),
            onSuccess: function (response) {
                form.reset();
                $(form).find('.qn-ref-code').removeData('previousCode');
                aturSumber($(form));
                $('#ModalTambah').modal('hide');
                tampilkanToastSukses(response.message);
                $('#page_filter').val('1');
                TabelQuestionnaireReference();
            }
        });
    });

    // ====================================================================
    // DETAIL
    // ====================================================================
    $(document).on('click', '.modal_detail', function () {
        $('#ModalDetail').modal('show');
        muatFragmen($('#FormDetail'), 'DetailQuestionnaireReference.php', { id_questionnaire: $(this).data('id') }, 'Gagal memuat detail data.');
    });

    // ====================================================================
    // EDIT
    // ====================================================================
    $(document).on('click', '.modal_edit', function () {
        const button = $('#ButtonEdit');
        $('#NotifikasiEdit').empty();
        button.prop('disabled', true);
        $('#ModalEdit').modal('show');
        muatFragmen($('#FormEdit'), 'FormEditQuestionnaireReference.php', { id_questionnaire: $(this).data('id') }, 'Gagal memuat form edit.', function () {
            aturSumber($('#ProsesEdit'));
            $('#ProsesEdit .qn-ref-code').data('previousCode', String($('#ProsesEdit .qn-ref-code').val() || '').trim());
            button.prop('disabled', $('#FormEdit').find('input[name="id_questionnaire"]').length === 0);
        });
    });

    $('#ProsesEdit').on('submit', function (e) {
        e.preventDefault();
        kirimForm({
            url: 'ProsesEditQuestionnaireReference.php',
            data: new FormData(this),
            button: $('#ButtonEdit'),
            notifikasi: $('#NotifikasiEdit'),
            onSuccess: function (response) {
                $('#ModalEdit').modal('hide');
                tampilkanToastSukses(response.message);
                TabelQuestionnaireReference();
            }
        });
    });

    // ====================================================================
    // KELOLA PERTANYAAN
    // ====================================================================
    $(document).on('click', '.modal_pertanyaan', function () {
        $('#qn_ref_questionnaire_id').val($(this).data('id'));
        $('#ModalPertanyaan').modal('show');
        muatDaftarPertanyaan();
    });

    // Tabel dimuat ulang saat modal ditutup karena jumlah pertanyaan mungkin berubah
    $('#ModalPertanyaan').on('hidden.bs.modal', function () {
        $('#ListPertanyaan, #FormPertanyaan').empty();
        TabelQuestionnaireReference();
    });

    $(document).on('click', '#ModalPertanyaan .qn-ref-item-add', function () {
        bukaFormPertanyaan({ action: 'create', parent_item_id: $(this).attr('data-parent-id') || '' });
    });

    $(document).on('click', '#ModalPertanyaan .qn-ref-item-edit', function () {
        bukaFormPertanyaan({ action: 'update', item_id: $(this).attr('data-item-id') });
    });

    $(document).on('click', '#ModalPertanyaan .qn-ref-item-delete', function () {
        bukaFormPertanyaan({ action: 'delete', item_id: $(this).attr('data-item-id') });
    });

    $(document).on('click', '#ModalPertanyaan .qn-ref-item-back', function () {
        muatDaftarPertanyaan();
    });

    $(document).on('change', '#FormPertanyaan .qn-ref-item-type', function () {
        aturTipePertanyaan();
    });

    $(document).on('click', '#FormPertanyaan .qn-ref-option-add', function () {
        tambahBarisPilihan();
    });

    $(document).on('click', '#FormPertanyaan .qn-ref-option-remove', function () {
        $(this).closest('.qn-ref-option-row').remove();
    });

    // Simpan/hapus pertanyaan: field dikumpulkan dari container form (bukan elemen <form> bersarang)
    $(document).on('click', '#FormPertanyaan .qn-ref-item-submit', function () {
        const $wrap = $('#FormPertanyaan .qn-ref-item-form');
        if ($wrap.find('.qn-ref-item-state').attr('data-ready') !== '1') {
            return;
        }
        // Field yang tersembunyi karena tidak sesuai tipe tidak dikirim
        const data = $wrap.find(':input').filter(function () {
            return !$(this).closest('.d-none').length || $(this).attr('type') === 'hidden';
        }).serialize() + '&csrf_token=' + encodeURIComponent($('#qn_ref_csrf').val());
        kirimForm({
            url: 'ProsesPertanyaanQuestionnaireReference.php',
            data: data,
            button: $(this),
            notifikasi: $wrap.find('.qn-ref-item-notice'),
            onSuccess: function (response) {
                tampilkanToastSukses(response.message);
                muatDaftarPertanyaan();
            }
        });
    });

    // ====================================================================
    // HAPUS
    // ====================================================================
    $(document).on('click', '.modal_hapus', function () {
        const button = $('#ButtonHapus');
        $('#NotifikasiHapus').empty();
        button.prop('disabled', true);
        $('#ModalHapus').modal('show');
        muatFragmen($('#FormHapus'), 'FormHapusQuestionnaireReference.php', { id_questionnaire: $(this).data('id') }, 'Gagal memuat konfirmasi hapus.', function () {
            button.prop('disabled', $('#FormHapus').find('.qn-ref-delete-state').attr('data-ready') !== '1');
        });
    });

    $('#ProsesHapus').on('submit', function (e) {
        e.preventDefault();
        let berhasil = false;
        kirimForm({
            url: 'ProsesHapusQuestionnaireReference.php',
            data: new FormData(this),
            button: $('#ButtonHapus'),
            notifikasi: $('#NotifikasiHapus'),
            onSuccess: function (response) {
                berhasil = true;
                $('#ModalHapus').modal('hide');
                tampilkanToastSukses(response.message);
                TabelQuestionnaireReference();
            },
            onComplete: function () {
                $('#ButtonHapus').prop('disabled', berhasil);
            }
        });
    });
});

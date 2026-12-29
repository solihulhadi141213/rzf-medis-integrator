<?php
/**
 * ModalQuestionnaireReference.php
 * Modal fitur Referensi Kuesioner: Filter, Export, Import, Tambah, Detail, Edit, Hapus, dan Kelola Pertanyaan.
 */

require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('List Questionnaire Reference')) {
    return;
}

$questionnaireReferenceCsrf = questionnaireReferenceEscape(questionnaireReferenceCsrfToken());
?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Jumlah Baris</label>
                        <select name="batas" id="batas" class="form-select">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="OrderBy" class="form-label">Dasar Urutan</label>
                        <select name="OrderBy" id="OrderBy" class="form-select">
                            <option value="">Data Terbaru</option>
                            <option value="questionnaireCode">Kode</option>
                            <option value="questionnaireTitle">Judul</option>
                            <option value="questionnaireSource">Sumber</option>
                            <option value="status">Status</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A To Z</option>
                            <option value="DESC" selected>Z To A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_source" class="form-label">Sumber</label>
                        <select name="source" id="filter_source" class="form-select">
                            <option value="">Semua</option>
                            <?php foreach (questionnaireReferenceSources() as $value => $label): ?>
                                <option value="<?= questionnaireReferenceEscape($value) ?>"><?= questionnaireReferenceEscape($value) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_status" class="form-label">Status</label>
                        <select name="status" id="filter_status" class="form-select">
                            <option value="">Semua</option>
                            <?php foreach (questionnaireReferenceStatuses() as $value => $label): ?>
                                <option value="<?= questionnaireReferenceEscape($value) ?>"><?= questionnaireReferenceEscape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua</option>
                            <option value="questionnaireCode">Kode</option>
                            <option value="questionnaireTitle">Judul</option>
                            <option value="questionnaireUrl">URL</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label for="keyword" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan"><i class="bi bi-check"></i> Tampilkan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (questionnaireReferenceHasAccess('Export Questionnaire Reference')): ?>
<!-- Export -->
<div class="modal fade" id="ModalExport" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Export Referensi Kuesioner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <b>Jumlah Data</b><br>
                    <h3 class="mb-0" id="ExportTotalQuestionnaireReference">0</h3>
                    <small class="text-muted" id="ExportItemQuestionnaireReference"></small>
                </div>
                <div class="alert alert-info mt-3 mb-0">
                    <small>File berisi 3 sheet (Kuesioner, Pertanyaan, Pilihan) dengan kolom awal yang sama seperti template import.</small>
                </div>
                <div id="NotifikasiExport" class="mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-simpan" id="ButtonExport"><i class="bi bi-download"></i> Export Excel</button>
                <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (questionnaireReferenceHasAccess('Import Questionnaire Reference')): ?>
<!-- Import -->
<div class="modal fade" id="ModalImport" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesImport" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $questionnaireReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upload"></i> Import Referensi Kuesioner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small><b>Tata Cara Import</b></small>
                    <ol class="small mb-3">
                        <li>Unduh template Excel <a href="_Page/QuestionnaireReference/TemplateQuestionnaireReference.xlsx" target="_blank" class="text-primary text-decoration-underline">TemplateQuestionnaireReference.xlsx</a>. Template berisi 3 sheet dan 2 kuesioner contoh; hapus atau ganti baris contoh sebelum mengimpor data asli.</li>
                        <li>Sheet <b>Kuesioner</b>: satu baris per kuesioner. <b>Kunci</b> (wajib, unik dalam file) menghubungkan baris ke sheet Pertanyaan dan Pilihan. <b>Sumber</b> diisi <code>Internal</code> atau <code>Kemenkes</code>; Kode wajib untuk Kemenkes dan boleh kosong untuk Internal (dibuat otomatis). URL kosong pada Kemenkes diisi otomatis.</li>
                        <li>Sheet <b>Pertanyaan</b>: <b>Tipe</b> memakai kode tipe (<code><?= questionnaireReferenceEscape(implode(', ', array_keys(questionnaireReferenceItemTypes()))) ?></code>). <b>LinkId Induk</b> diisi linkId grup induk, atau kosong untuk tingkat atas. Wajib/Berulang diisi <code>Ya</code> atau <code>Tidak</code>.</li>
                        <li>Sheet <b>Pilihan</b>: pilihan jawaban untuk pertanyaan bertipe <code>choice</code> atau <code>open-choice</code> (minimal satu per pertanyaan).</li>
                        <li>Jangan mengubah judul kolom. Satu baris yang salah membatalkan seluruh kuesioner tersebut; kuesioner lain tetap diproses.</li>
                    </ol>
                    <div class="alert alert-warning py-2 mb-3">
                        <small>Ukuran file maksimal <b>2 MB</b>. Jika data terlalu besar, bagi (split) menjadi beberapa file lalu import satu per satu.</small>
                    </div>
                    <input type="file" name="file_questionnaire_reference" id="file_questionnaire_reference" class="d-none" accept=".xlsx,.xls">
                    <div class="dropzone-patient" id="DropzoneQuestionnaireReference" role="button" tabindex="0" aria-label="Pilih file Excel">
                        <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                        <div class="dropzone-text" id="DropzoneTextQuestionnaireReference">Seret file Excel ke sini atau klik untuk memilih</div>
                    </div>
                    <div id="NotifikasiImport" class="patient-import-results mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonImport"><i class="bi bi-upload"></i> Import</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (questionnaireReferenceHasAccess('Tambah Questionnaire Reference')): ?>
<!-- Tambah -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" class="qn-ref-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $questionnaireReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus-lg"></i> Tambah Referensi Kuesioner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php questionnaireReferenceRenderFormFields('tambah'); ?>
                    <div id="NotifikasiTambah" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonTambah"><i class="bi bi-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (questionnaireReferenceHasAccess('Detail Questionnaire Reference')): ?>
<!-- Detail -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Referensi Kuesioner</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="FormDetail"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-batal" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (questionnaireReferenceHasAccess('Edit Questionnaire Reference')): ?>
<!-- Edit -->
<div class="modal fade" id="ModalEdit" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" class="qn-ref-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $questionnaireReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Referensi Kuesioner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"></div>
                    <div id="NotifikasiEdit" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonEdit"><i class="bi bi-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Kelola Pertanyaan (daftar pertanyaan dan form pertanyaan bergantian di dalam modal yang sama) -->
<div class="modal fade" id="ModalPertanyaan" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-list-check"></i> Kelola Pertanyaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="qn_ref_csrf" value="<?= $questionnaireReferenceCsrf ?>">
                <input type="hidden" id="qn_ref_questionnaire_id" value="">
                <div id="ListPertanyaan"></div>
                <div id="FormPertanyaan" class="d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-batal" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (questionnaireReferenceHasAccess('Hapus Questionnaire Reference')): ?>
<!-- Hapus -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $questionnaireReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3"></i> Hapus Referensi Kuesioner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"></div>
                    <div id="NotifikasiHapus" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan btn-danger" id="ButtonHapus" disabled><i class="bi bi-trash3"></i> Hapus</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
/**
 * ModalProcedureResume.php
 * Kumpulan modal untuk fitur rekam medis Procedure Resume (tindakan pasien).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('List Procedure')) {
    return;
}

$procedureCsrf = procedureResumeEscape(procedureResumeCsrfToken());
try {
    $procedureCategories = procedureResumeCategories();
} catch (Throwable $exception) {
    error_log('[Procedure Resume filter categories] ' . $exception->getMessage());
    $procedureCategories = [];
}

// ---------- Modal detail sederhana (isi dimuat lewat AJAX) ----------
$renderInfoModal = static function (string $modalId, string $bodyId, string $icon, string $title): void {
    ?>
    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi <?= $icon ?>"></i> <?= $title ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="<?= $bodyId ?>"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php
};

// ---------- Modal berisi form (header, isi AJAX, notifikasi, tombol aksi) ----------
$renderFormModal = static function (string $modalId, string $formId, string $bodyId, string $noticeId, string $buttonId, string $icon, string $title, string $buttonHtml, bool $scroll = false) use ($procedureCsrf): void {
    ?>
    <div class="modal fade<?= $scroll ? ' patient-scroll-form' : '' ?>" id="<?= $modalId ?>" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg<?= $scroll ? ' modal-dialog-scrollable' : '' ?>">
            <div class="modal-content">
                <form action="javascript:void(0);" id="<?= $formId ?>" class="procedure-resume-form" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= $procedureCsrf ?>">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi <?= $icon ?>"></i> <?= $title ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="<?= $bodyId ?>"></div>
                        <div class="mt-3" id="<?= $noticeId ?>"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-simpan btn-rounded" id="<?= $buttonId ?>" disabled><?= $buttonHtml ?></button>
                        <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Tutup
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php
};
?>
<!-- ================================================================== -->
<!-- Filter Data -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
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
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
                            <option value="5">5</option>
                            <option selected value="10">10</option>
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
                            <option value="">Terbaru (ID)</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="patientName">Nama Pasien</option>
                            <option value="registrationDatetime">Tgl.Kunjungan</option>
                            <option value="procedureStart">Pelaksanaan</option>
                            <option value="procedureCategoryName">Kategori</option>
                            <option value="procedureName">Tindakan</option>
                            <option value="icd9Code">ICD9</option>
                            <option value="satusehatCode">ID Procedure</option>
                            <option value="procedureEnd">Status (Waktu Selesai)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A To Z</option>
                            <option selected value="DESC">Z To A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_category" class="form-label">Kategori Tindakan</label>
                        <select name="category" id="filter_category" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($procedureCategories as $category): ?>
                                <option value="<?= procedureResumeEscape($category) ?>"><?= procedureResumeEscape($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_status" class="form-label">Status</label>
                            <select name="procedure_status" id="filter_status" class="form-select">
                                <option value="">Semua</option>
                                <option value="done">Selesai</option>
                                <option value="plan">Rencana</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="filter_satusehat" class="form-label">ID Procedure</label>
                            <select name="satusehat_status" id="filter_satusehat" class="form-select">
                                <option value="">Semua</option>
                                <option value="sent">Sudah Ada</option>
                                <option value="unsent">Belum Ada</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_date_from" class="form-label">Pelaksanaan Dari</label>
                            <input type="date" name="date_from" id="filter_date_from" class="form-control">
                        </div>
                        <div class="col-6">
                            <label for="filter_date_to" class="form-label">Sampai</label>
                            <input type="date" name="date_to" id="filter_date_to" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="patientName">Nama Pasien</option>
                            <option value="procedureName">Tindakan</option>
                            <option value="icd9Code">ICD9</option>
                            <option value="satusehatCode">ID Procedure</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari No.RM, nama pasien, tindakan...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded">
                        <i class="bi bi-check"></i> Tampilkan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (procedureResumeHasAccess('Create Procedure')): ?>
<!-- Tambah Tindakan (isi dapat digulir) -->
<?php $renderFormModal('ModalTambah', 'ProsesTambah', 'FormTambah', 'NotifikasiTambah', 'ButtonTambah', 'bi-plus', 'Tambah Procedure Resume', '<i class="bi bi-save"></i> Simpan', true); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('Update Procedure')): ?>
<!-- Edit Tindakan (isi dapat digulir) -->
<?php $renderFormModal('ModalEdit', 'ProsesEdit', 'FormEdit', 'NotifikasiEdit', 'ButtonEdit', 'bi-pencil-square', 'Edit Procedure Resume', '<i class="bi bi-save"></i> Simpan', true); ?>
<!-- Kirim Tindakan ke SATUSEHAT (klik badge Kirim; isi dapat digulir) -->
<?php $renderFormModal('ModalKirim', 'ProsesKirim', 'FormKirim', 'NotifikasiKirim', 'ButtonKirim', 'bi-send', 'Kirim Procedure ke SATUSEHAT', '<i class="bi bi-send"></i> Kirim', true); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('Create Procedure') || procedureResumeHasAccess('Update Procedure')): ?>
<!-- Hasil pengiriman SATUSEHAT (data tersimpan, tetapi pengiriman gagal) -->
<?php $renderInfoModal('ModalResponSatuSehat', 'FormResponSatuSehat', 'bi-cloud-slash', 'Pengiriman SATUSEHAT'); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('Detail Procedure')): ?>
<!-- Detail Tindakan dan Detail Procedure SATUSEHAT (klik ID Procedure) -->
<?php $renderInfoModal('ModalDetail', 'FormDetail', 'bi-info-circle', 'Detail Procedure Resume'); ?>
<?php $renderInfoModal('ModalDetailSatuSehat', 'FormDetailSatuSehat', 'bi-cloud-check', 'Detail Procedure (SATUSEHAT)'); ?>

<!-- ================================================================== -->
<!-- Kelola Performer (nakes yang terlibat dalam tindakan) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalPerformer" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-people"></i> Performer Tindakan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (procedureResumeHasAccess('Add Performer') || procedureResumeHasAccess('Update Performer') || procedureResumeHasAccess('Delete Performer')): ?>
                    <!-- Area form tambah/edit/hapus performer (diisi lewat AJAX) -->
                    <div id="PerformerAction" class="border rounded p-3 mb-3 d-none">
                        <form action="javascript:void(0);" id="ProsesPerformer" class="procedure-resume-form" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?= $procedureCsrf ?>">
                            <div id="FormPerformer"></div>
                            <div class="mt-3" id="NotifikasiPerformer"></div>
                            <div class="d-flex justify-content-end gap-2 mt-3">
                                <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonPerformer" disabled><i class="bi bi-save"></i> Simpan</button>
                                <button type="button" class="btn btn-batal btn-rounded procedure-resume-performer-cancel">
                                    <i class="bi bi-x-circle"></i> Batal
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
                <div id="ListPerformer"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (procedureResumeHasAccess('List Patient')): ?>
<!-- Detail Pasien (klik No.RM, memakai detail fitur Pasien) -->
<?php $renderInfoModal('ModalDetailPasien', 'FormDetailPasien', 'bi-person-vcard', 'Detail Master Pasien'); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('Detail Encounter')): ?>
<!-- Detail Kunjungan (klik Tgl.Kunjungan, memakai detail fitur Kunjungan) -->
<?php $renderInfoModal('ModalDetailKunjungan', 'FormDetailKunjungan', 'bi-calendar-check', 'Detail Kunjungan'); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('List Procedure Reference')): ?>
<!-- Detail Referensi Tindakan (klik Tindakan, memakai detail fitur Referensi Tindakan) -->
<?php $renderInfoModal('ModalDetailReferensi', 'FormDetailReferensi', 'bi-clipboard2-pulse', 'Detail Referensi Tindakan'); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('List ICD')): ?>
<!-- Detail ICD9 (klik ICD9, data dari tabel icd) -->
<?php $renderInfoModal('ModalDetailIcd', 'FormDetailIcd', 'bi-journal-medical', 'Detail Referensi ICD9'); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('Delete Procedure')): ?>
<!-- Hapus Tindakan (permanen) -->
<?php $renderFormModal('ModalHapus', 'ProsesHapus', 'FormHapus', 'NotifikasiHapus', 'ButtonHapus', 'bi-trash3', 'Hapus Procedure Resume', '<i class="bi bi-check"></i> Ya, Hapus'); ?>
<?php endif; ?>

<?php if (procedureResumeHasAccess('Export Procedure')): ?>
<!-- ================================================================== -->
<!-- Export (seluruh data) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/ProcedureResume/ProsesExportProcedureResume.php" method="GET" target="_blank" id="ProsesExport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Procedure Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <b>Jumlah Data</b><br>
                        <h3 class="mb-0" id="total_data_export">-</h3>
                    </div>
                    <div class="alert alert-warning text-center mb-0">
                        <small>
                            <b>PENTING</b><br>
                            Seluruh data tindakan beserta performernya diekspor tanpa batasan filter.
                            Semakin banyak data, semakin lama waktu yang dibutuhkan untuk memproses permintaan anda.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonExport">
                        <i class="bi bi-download"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

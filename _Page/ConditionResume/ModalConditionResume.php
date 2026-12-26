<?php
/**
 * ModalConditionResume.php
 * Kumpulan modal untuk fitur rekam medis Condition Resume (diagnosis pasien).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('List Condition')) {
    return;
}

$conditionCsrf = conditionEscape(conditionCsrfToken());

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
$renderFormModal = static function (string $modalId, string $formId, string $bodyId, string $noticeId, string $buttonId, string $icon, string $title, string $buttonHtml, bool $scroll = false) use ($conditionCsrf): void {
    ?>
    <div class="modal fade<?= $scroll ? ' patient-scroll-form' : '' ?>" id="<?= $modalId ?>" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg<?= $scroll ? ' modal-dialog-scrollable' : '' ?>">
            <div class="modal-content">
                <form action="javascript:void(0);" id="<?= $formId ?>" class="condition-resume-form" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= $conditionCsrf ?>">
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
                            <option value="doctorName">Dokter</option>
                            <option value="category">Kategori</option>
                            <option value="icdCode">ICD Code</option>
                            <option value="caseStatus">Kasus</option>
                            <option value="certaintyStatus">Kepastian</option>
                            <option value="idCondition">ID Condition</option>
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
                        <label for="filter_category" class="form-label">Kategori</label>
                        <select name="category" id="filter_category" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php foreach (conditionCategories() as $value => $label): ?>
                                <option value="<?= conditionEscape($value) ?>"><?= conditionEscape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_case" class="form-label">Kasus</label>
                            <select name="caseStatus" id="filter_case" class="form-select">
                                <option value="">Semua</option>
                                <?php foreach (conditionCaseStatuses() as $value => $label): ?>
                                    <option value="<?= conditionEscape($value) ?>"><?= conditionEscape($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="filter_certainty" class="form-label">Kepastian</label>
                            <select name="certaintyStatus" id="filter_certainty" class="form-select">
                                <option value="">Semua</option>
                                <?php foreach (conditionCertaintyStatuses() as $value => $label): ?>
                                    <option value="<?= conditionEscape($value) ?>"><?= conditionEscape($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_icd_version" class="form-label">Versi ICD</label>
                            <select name="icdVersion" id="filter_icd_version" class="form-select">
                                <option value="">Semua</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="filter_satusehat" class="form-label">ID Condition</label>
                            <select name="satusehat_status" id="filter_satusehat" class="form-select">
                                <option value="">Semua</option>
                                <option value="sent">Sudah Ada</option>
                                <option value="unsent">Belum Ada</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="patientName">Nama Pasien</option>
                            <option value="doctorName">Dokter</option>
                            <option value="icdCode">ICD Code</option>
                            <option value="icdDescription">Deskripsi ICD</option>
                            <option value="idCondition">ID Condition</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari No.RM, nama pasien, kode ICD...">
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

<?php if (conditionHasAccess('Create Condition')): ?>
<!-- Tambah Diagnosis -->
<?php $renderFormModal('ModalTambah', 'ProsesTambah', 'FormTambah', 'NotifikasiTambah', 'ButtonTambah', 'bi-plus', 'Tambah Condition Resume', '<i class="bi bi-save"></i> Simpan'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('Update Condition')): ?>
<!-- Edit Diagnosis -->
<?php $renderFormModal('ModalEdit', 'ProsesEdit', 'FormEdit', 'NotifikasiEdit', 'ButtonEdit', 'bi-pencil-square', 'Edit Condition Resume', '<i class="bi bi-save"></i> Simpan'); ?>
<!-- Kirim Diagnosis ke SATUSEHAT (klik badge Kirim; isi dapat digulir) -->
<?php $renderFormModal('ModalKirim', 'ProsesKirim', 'FormKirim', 'NotifikasiKirim', 'ButtonKirim', 'bi-send', 'Kirim Condition ke SATUSEHAT', '<i class="bi bi-send"></i> Kirim', true); ?>
<?php endif; ?>

<?php if (conditionHasAccess('Create Condition') || conditionHasAccess('Update Condition')): ?>
<!-- Hasil pengiriman SATUSEHAT (data tersimpan, tetapi pengiriman gagal) -->
<?php $renderInfoModal('ModalResponSatuSehat', 'FormResponSatuSehat', 'bi-cloud-slash', 'Pengiriman SATUSEHAT'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('Detail Condition')): ?>
<!-- Detail Diagnosis dan Detail Condition SATUSEHAT (klik ID Condition) -->
<?php $renderInfoModal('ModalDetail', 'FormDetail', 'bi-info-circle', 'Detail Condition Resume'); ?>
<?php $renderInfoModal('ModalDetailSatuSehat', 'FormDetailSatuSehat', 'bi-cloud-check', 'Detail Condition (SATUSEHAT)'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('List Patient')): ?>
<!-- Detail Pasien (klik No.RM, memakai detail fitur Pasien) -->
<?php $renderInfoModal('ModalDetailPasien', 'FormDetailPasien', 'bi-person-vcard', 'Detail Master Pasien'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('Detail Encounter')): ?>
<!-- Detail Kunjungan (klik Tgl.Kunjungan, memakai detail fitur Kunjungan) -->
<?php $renderInfoModal('ModalDetailKunjungan', 'FormDetailKunjungan', 'bi-calendar-check', 'Detail Kunjungan'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('List ICD')): ?>
<!-- Detail ICD (klik ICD Code, data dari tabel icd) -->
<?php $renderInfoModal('ModalDetailIcd', 'FormDetailIcd', 'bi-journal-medical', 'Detail Referensi ICD'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('Delete Condition')): ?>
<!-- Hapus Diagnosis (permanen) -->
<?php $renderFormModal('ModalHapus', 'ProsesHapus', 'FormHapus', 'NotifikasiHapus', 'ButtonHapus', 'bi-trash3', 'Hapus Condition Resume', '<i class="bi bi-check"></i> Ya, Hapus'); ?>
<?php endif; ?>

<?php if (conditionHasAccess('Export Condition')): ?>
<!-- ================================================================== -->
<!-- Export (seluruh data) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/ConditionResume/ProsesExportConditionResume.php" method="GET" target="_blank" id="ProsesExport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Condition Resume</h5>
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
                            Seluruh data diagnosis diekspor tanpa batasan filter.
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

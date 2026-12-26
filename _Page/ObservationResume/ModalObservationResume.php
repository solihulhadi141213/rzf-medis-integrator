<?php
/**
 * ModalObservationResume.php
 * Kumpulan modal untuk fitur rekam medis Observation Resume (hasil pemeriksaan pasien).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Resume')) {
    return;
}

$observationResumeCsrf = observationEscape(observationResumeCsrfToken());
try {
    $filterCategories = observationResumeCategories();
} catch (Throwable $exception) {
    error_log('[Observation Resume filter categories] ' . $exception->getMessage());
    $filterCategories = [];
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
                            <option value="observationAt">Waktu Periksa</option>
                            <option value="categoryName">Kategori</option>
                            <option value="observationName">Pemeriksaan</option>
                            <option value="satuSehatCode">ID Observation</option>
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
                        <label for="filter_category" class="form-label">Kategori Pemeriksaan</label>
                        <select name="categoryName" id="filter_category" class="form-select">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($filterCategories as $category): ?>
                                <option value="<?= observationEscape($category) ?>"><?= observationEscape($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_reference" class="form-label">Pemeriksaan</label>
                        <select name="observationReferenceId" id="filter_reference" class="form-select" disabled>
                            <option value="">Semua Pemeriksaan</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_date_from" class="form-label">Waktu Periksa Dari</label>
                            <input type="date" name="date_from" id="filter_date_from" class="form-control">
                        </div>
                        <div class="col-6">
                            <label for="filter_date_to" class="form-label">Sampai</label>
                            <input type="date" name="date_to" id="filter_date_to" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="filter_satusehat" class="form-label">ID Observation</label>
                        <select name="satusehat_status" id="filter_satusehat" class="form-select">
                            <option value="">Semua</option>
                            <option value="sent">Sudah Ada</option>
                            <option value="unsent">Belum Ada</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="patientName">Nama Pasien</option>
                            <option value="observationName">Pemeriksaan</option>
                            <option value="personelName">Tenaga Medis</option>
                            <option value="satuSehatCode">ID Observation</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari No.RM, nama pasien, pemeriksaan...">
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

<?php if (observationHasAccess('Tambah Observation Resume')): ?>
<!-- ================================================================== -->
<!-- Tambah Hasil Pemeriksaan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" class="observation-resume-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationResumeCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Observation Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormTambah"></div>
                    <div class="mt-3" id="NotifikasiTambah"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah">
                        <i class="bi bi-save"></i> Simpan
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

<?php if (observationHasAccess('Edit Observation Resume')): ?>
<!-- ================================================================== -->
<!-- Edit Hasil Pemeriksaan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalEdit" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" class="observation-resume-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationResumeCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Observation Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"></div>
                    <div class="mt-3" id="NotifikasiEdit"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonEdit">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Kirim Hasil Pemeriksaan ke SATUSEHAT (klik badge Kirim) -->
<!-- ================================================================== -->
<div class="modal fade patient-scroll-form" id="ModalKirim" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesKirim" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationResumeCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-send"></i> Kirim Observation ke SATUSEHAT</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormKirim"></div>
                    <div class="mt-3" id="NotifikasiKirim"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonKirim" disabled>
                        <i class="bi bi-send"></i> Kirim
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

<?php if (observationHasAccess('Tambah Observation Resume') || observationHasAccess('Edit Observation Resume')): ?>
<!-- ================================================================== -->
<!-- Hasil pengiriman SATUSEHAT (data tersimpan, tetapi pengiriman gagal) -->
<!-- ================================================================== -->
<?php $renderInfoModal('ModalResponSatuSehat', 'FormResponSatuSehat', 'bi-cloud-slash', 'Pengiriman SATUSEHAT'); ?>
<?php endif; ?>

<?php if (observationHasAccess('Detail Observation Resume')): ?>
<!-- ================================================================== -->
<!-- Detail Hasil Pemeriksaan dan Detail Observation SATUSEHAT (klik ID Observation) -->
<!-- ================================================================== -->
<?php $renderInfoModal('ModalDetail', 'FormDetail', 'bi-info-circle', 'Detail Observation Resume'); ?>
<?php $renderInfoModal('ModalDetailSatuSehat', 'FormDetailSatuSehat', 'bi-cloud-check', 'Detail Observation (SATUSEHAT)'); ?>
<?php endif; ?>

<?php if (observationHasAccess('List Patient')): ?>
<!-- Detail Pasien (klik No.RM, memakai detail fitur Pasien) -->
<?php $renderInfoModal('ModalDetailPasien', 'FormDetailPasien', 'bi-person-vcard', 'Detail Master Pasien'); ?>
<?php endif; ?>

<?php if (observationHasAccess('Detail Encounter')): ?>
<!-- Detail Kunjungan (klik Tgl.Kunjungan, memakai detail fitur Kunjungan) -->
<?php $renderInfoModal('ModalDetailKunjungan', 'FormDetailKunjungan', 'bi-calendar-check', 'Detail Kunjungan'); ?>
<?php endif; ?>

<?php if (observationHasAccess('Detail Observation Reference')): ?>
<!-- Detail Referensi Pemeriksaan (klik Pemeriksaan, memakai detail fitur Observation) -->
<?php $renderInfoModal('ModalDetailReferensi', 'FormDetailReferensi', 'bi-clipboard2-pulse', 'Detail Referensi Pemeriksaan'); ?>
<?php endif; ?>

<?php if (observationHasAccess('Hapus Observation Resume')): ?>
<!-- ================================================================== -->
<!-- Hapus Hasil Pemeriksaan (permanen) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationResumeCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3"></i> Hapus Observation Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"></div>
                    <div class="mt-2" id="NotifikasiHapus"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapus">
                        <i class="bi bi-check"></i> Ya, Hapus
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

<?php if (observationHasAccess('Export Observation Resume')): ?>
<!-- ================================================================== -->
<!-- Export (seluruh data) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/ObservationResume/ProsesExportObservationResume.php" method="GET" target="_blank" id="ProsesExport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Observation Resume</h5>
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
                            Seluruh data hasil pemeriksaan diekspor tanpa batasan filter.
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

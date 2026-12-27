<?php
/**
 * ModalEpisodeOfCareResume.php
 * Kumpulan modal untuk fitur rekam medis Episode Of Care.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('List Episode Of Care')) {
    return;
}

$eocResumeCsrf = eocResumeEscape(eocResumeCsrfToken());

// ---------- Modal detail sederhana (isi dimuat lewat AJAX) ----------
// $scroll = false: isi modal tidak dibungkus scroll (dropdown Select2 di dalamnya tidak terpotong)
$renderInfoModal = static function (string $modalId, string $bodyId, string $icon, string $title, bool $scroll = true): void {
    ?>
    <div class="modal fade" id="<?= $modalId ?>" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg<?= $scroll ? ' modal-dialog-scrollable' : '' ?>">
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
$renderFormModal = static function (string $modalId, string $formId, string $bodyId, string $noticeId, string $buttonId, string $icon, string $title, string $buttonHtml, bool $scroll = false, string $buttonClass = 'btn-simpan') use ($eocResumeCsrf): void {
    ?>
    <div class="modal fade<?= $scroll ? ' patient-scroll-form' : '' ?>" id="<?= $modalId ?>" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
        <div class="modal-dialog modal-lg<?= $scroll ? ' modal-dialog-scrollable' : '' ?>">
            <div class="modal-content">
                <form action="javascript:void(0);" id="<?= $formId ?>" class="eoc-resume-form" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= $eocResumeCsrf ?>">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi <?= $icon ?>"></i> <?= $title ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="<?= $bodyId ?>"></div>
                        <div class="mt-3" id="<?= $noticeId ?>"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn <?= $buttonClass ?> btn-rounded" id="<?= $buttonId ?>" disabled><?= $buttonHtml ?></button>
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
                            <option value="diagnosis">Diagnosis</option>
                            <option value="referenceName">Episode Of Care</option>
                            <option value="personelName">Tenaga Medis</option>
                            <option value="satuSehatCode">ID EOC</option>
                            <option value="episodeOfCareStatus">Status</option>
                            <option value="episodeOfCareStart">Tanggal Mulai</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A To Z</option>
                            <option selected value="DESC">Z To A</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_status" class="form-label">Status</label>
                            <select name="episodeOfCareStatus" id="filter_status" class="form-select">
                                <option value="">Semua</option>
                                <option value="planned">Direncanakan</option>
                                <option value="waitlist">Daftar Tunggu</option>
                                <option value="active">Aktif</option>
                                <option value="onhold">Ditunda</option>
                                <option value="finished">Selesai</option>
                                <option value="cancelled">Dibatalkan</option>
                                <option value="entered-in-error">Salah Input</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="filter_satusehat" class="form-label">ID EOC</label>
                            <select name="satusehat_status" id="filter_satusehat" class="form-select">
                                <option value="">Semua</option>
                                <option value="sent">Sudah Ada</option>
                                <option value="unsent">Belum Ada</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="filter_date_from" class="form-label">Kunjungan Dari</label>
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
                            <option value="diagnosis">Diagnosis</option>
                            <option value="referenceName">Episode Of Care</option>
                            <option value="personelName">Tenaga Medis</option>
                            <option value="episodeOfCareCode">Kode Lokal EOC</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari No.RM, nama pasien, diagnosis...">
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

<?php if (eocResumeHasAccess('Create Episode Of Care')): ?>
<!-- Tambah Episode Of Care (isi dapat digulir) -->
<?php $renderFormModal('ModalTambah', 'ProsesTambah', 'FormTambah', 'NotifikasiTambah', 'ButtonTambah', 'bi-plus', 'Tambah Episode Of Care', '<i class="bi bi-save"></i> Simpan', true); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('Update Episode Of Care')): ?>
<!-- Edit Episode Of Care (isi dapat digulir) -->
<?php $renderFormModal('ModalEdit', 'ProsesEdit', 'FormEdit', 'NotifikasiEdit', 'ButtonEdit', 'bi-pencil-square', 'Edit Episode Of Care', '<i class="bi bi-save"></i> Simpan', true); ?>
<!-- Kirim Episode Of Care ke SATUSEHAT (klik badge Kirim; isi dapat digulir) -->
<?php $renderFormModal('ModalKirim', 'ProsesKirim', 'FormKirim', 'NotifikasiKirim', 'ButtonKirim', 'bi-send', 'Kirim Episode Of Care ke SATUSEHAT', '<i class="bi bi-send"></i> Kirim', true); ?>
<!-- Kelola Kunjungan (Encounter) yang terikat pada Episode Of Care -->
<?php $renderInfoModal('ModalKunjungan', 'FormKunjungan', 'bi-link-45deg', 'Kelola Kunjungan Episode Of Care', false); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('Create Episode Of Care') || eocResumeHasAccess('Update Episode Of Care')): ?>
<!-- Hasil pengiriman SATUSEHAT (data tersimpan, tetapi pengiriman gagal) -->
<?php $renderInfoModal('ModalResponSatuSehat', 'FormResponSatuSehat', 'bi-cloud-slash', 'Pengiriman SATUSEHAT'); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('Detail Episode Of Care')): ?>
<!-- Detail Episode Of Care dan Detail EpisodeOfCare SATUSEHAT (klik ID EOC) -->
<?php $renderInfoModal('ModalDetail', 'FormDetail', 'bi-info-circle', 'Detail Episode Of Care'); ?>
<?php $renderInfoModal('ModalDetailSatuSehat', 'FormDetailSatuSehat', 'bi-cloud-check', 'Detail Episode Of Care (SATUSEHAT)'); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('List Patient')): ?>
<!-- Detail Pasien (klik No.RM, memakai detail fitur Pasien) -->
<?php $renderInfoModal('ModalDetailPasien', 'FormDetailPasien', 'bi-person-vcard', 'Detail Master Pasien'); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('Detail Encounter')): ?>
<!-- Detail Kunjungan (klik Tgl.Kunjungan atau Detail pada Kelola Kunjungan, memakai detail fitur Kunjungan) -->
<?php $renderInfoModal('ModalDetailKunjungan', 'FormDetailKunjungan', 'bi-calendar-check', 'Detail Kunjungan'); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('List Episode Of Care Reference')): ?>
<!-- Detail Referensi Episode Of Care (klik Episode Of Care, memakai detail fitur Episode Perawatan) -->
<?php $renderInfoModal('ModalDetailReferensi', 'FormDetailReferensi', 'bi-journal-medical', 'Detail Referensi Episode Of Care'); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('Delete Episode Of Care')): ?>
<!-- Hapus Episode Of Care (permanen) -->
<?php $renderFormModal('ModalHapus', 'ProsesHapus', 'FormHapus', 'NotifikasiHapus', 'ButtonHapus', 'bi-trash3', 'Hapus Episode Of Care', '<i class="bi bi-trash3"></i> Hapus', false, 'btn-simpan btn-danger'); ?>
<?php endif; ?>

<?php if (eocResumeHasAccess('Export Episode Of Care')): ?>
<!-- ================================================================== -->
<!-- Export (seluruh data) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/EpisodeOfCareResume/ProsesExportEpisodeOfCareResume.php" method="GET" target="_blank" id="ProsesExport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Episode Of Care</h5>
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
                            Seluruh data episode of care diekspor tanpa batasan filter.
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

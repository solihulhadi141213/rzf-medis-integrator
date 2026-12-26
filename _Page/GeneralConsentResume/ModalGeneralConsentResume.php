<?php
/**
 * ModalGeneralConsentResume.php
 * Kumpulan modal fitur General Consent: filter, buat, detail, lengkapi tanda tangan, hapus, dan export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List General Consent Resume')) {
    return;
}

$consentCsrf = patientEscape(consentCsrfToken());
$consentCanDelete = patientHasAccess('Delete General Consent Resume');
?>
<!-- ================================================================== -->
<!-- Filter Data -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Batas Data</label>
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
                            <option value="">Terbaru (ID)</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="name">Nama Pasien</option>
                            <option value="registrationDatetime">Tgl Kunjungan</option>
                            <option value="destination">Tujuan</option>
                            <option value="petugas">Petugas</option>
                            <option value="penandatangan">Penandatangan</option>
                            <option value="id_consent">ID Consent</option>
                            <option value="status">Status</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A ke Z</option>
                            <option value="DESC" selected>Z ke A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_document_status" class="form-label">Dokumen</label>
                        <select name="document_status" id="filter_document_status" class="form-select">
                            <option value="">Semua</option>
                            <option value="none">Belum dibuat</option>
                            <option value="unsigned">Belum ditandatangani pihak pasien</option>
                            <option value="signed">Sudah ditandatangani</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="name">Nama Pasien</option>
                            <option value="destination">Tujuan</option>
                            <option value="petugas">Petugas</option>
                            <option value="penandatangan">Penandatangan</option>
                            <option value="id_consent">ID Consent</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari kunjungan...">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check"></i> Tampilkan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (patientHasAccess('Creat General Consent Resume')): ?>
<!-- ================================================================== -->
<!-- Buat General Consent -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesCreate" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $consentCsrf ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-file-earmark-plus"></i> Buat General Consent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormCreate"></div>
                    <div class="mt-3" id="NotifikasiCreate"></div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonCreate"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (patientHasAccess('Detail General Consent Resume')): ?>
<!-- ================================================================== -->
<!-- Detail General Consent -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title"><i class="bi bi-file-earmark-text"></i> Detail General Consent</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetail"></div></div>
            <div class="modal-footer border-0">
                <a href="#" target="_blank" rel="noopener" class="btn btn-simpan btn-rounded d-none" id="ButtonCetak"><i class="bi bi-printer"></i> Cetak</a>
                <?php if ($consentCanDelete): ?>
                    <button type="button" class="btn btn-simpan btn-danger btn-rounded gc-delete d-none" id="ButtonHapusDetail"><i class="bi bi-trash"></i> Hapus</button>
                <?php endif; ?>
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (patientHasAccess('Update General Consent Resume')): ?>
<!-- ================================================================== -->
<!-- Lengkapi Tanda Tangan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalLengkapi" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesLengkapi" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $consentCsrf ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Lengkapi General Consent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormLengkapi"></div>
                    <div class="mt-3" id="NotifikasiLengkapi"></div>
                </div>
                <div class="modal-footer border-0">
                    <?php if ($consentCanDelete): ?>
                        <button type="button" class="btn btn-simpan btn-danger btn-rounded gc-delete d-none" id="ButtonHapusLengkapi"><i class="bi bi-trash"></i> Hapus</button>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonLengkapi"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($consentCanDelete): ?>
<!-- ================================================================== -->
<!-- Hapus General Consent (permanen) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $consentCsrf ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus General Consent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"></div>
                    <div class="mt-3" id="NotifikasiHapus"></div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-simpan btn-danger btn-rounded" id="ButtonHapus"><i class="bi bi-trash"></i> Ya, Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (patientHasAccess('List Patient')): ?>
<!-- ================================================================== -->
<!-- Detail Pasien (klik No.RM, memakai detail fitur Pasien) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetailPasien" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title"><i class="bi bi-person-vcard"></i> Detail Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetailPasien"></div></div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (patientHasAccess('Detail Encounter')): ?>
<!-- ================================================================== -->
<!-- Detail Kunjungan (klik Tgl Kunjungan, memakai detail fitur Kunjungan) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetailKunjungan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title"><i class="bi bi-calendar-check"></i> Detail Kunjungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetailKunjungan"></div></div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (patientHasAccess('Detail General Consent Resume')): ?>
<!-- ================================================================== -->
<!-- Detail Consent dari SATUSEHAT (klik ID Consent) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetailSatuSehat" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title"><i class="bi bi-cloud-check"></i> Detail Consent (SATUSEHAT)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetailSatuSehat"></div></div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (patientHasAccess('Update General Consent Resume')): ?>
<!-- ================================================================== -->
<!-- Kirim Consent ke SATUSEHAT -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalKirim" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesKirim" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $consentCsrf ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-send"></i> Kirim Consent ke SATUSEHAT</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormKirim"></div>
                    <div class="mt-3" id="NotifikasiKirim"></div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonKirim" disabled><i class="bi bi-send"></i> Kirim</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ================================================================== -->
<!-- Export Excel -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/GeneralConsentResume/ProsesExport.php" method="GET" target="_blank" id="ProsesExport" autocomplete="off">
                <div class="modal-header border-0">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export General Consent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <b>Jumlah Data</b><br>
                        <h3 class="mb-0 fw-bold" id="total_data_export">-</h3>
                    </div>
                    <div class="alert alert-warning text-center mb-0">
                        <small>
                            <b>PENTING</b><br>
                            Seluruh dokumen General Consent diekspor tanpa batasan filter.
                            Semakin banyak data, semakin lama waktu yang dibutuhkan untuk memproses permintaan anda.
                        </small>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonExport"><i class="bi bi-download"></i> Export Excel</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

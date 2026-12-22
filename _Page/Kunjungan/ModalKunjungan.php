<?php
/**
 * ModalKunjungan.php
 * Markup seluruh modal fitur Kunjungan: filter, tambah pasien, tambah kunjungan, detail,
 * edit, hapus, ekspor, dan detail pasien.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('List Encounter')) {
    return;
}

$canCreateEncounter = encounterHasAccess('Create Encounter');
$canUpdateEncounter = encounterHasAccess('Update Encounter');
$canDeleteEncounter = encounterHasAccess('Delete Encounter');
$canDetailEncounter = encounterHasAccess('Detail Encounter');
$canCreatePatient = encounterHasAccess('Create Patient');
$canListPatient = encounterHasAccess('List Patient');
$csrfToken = encounterCsrfToken();
?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Data Kunjungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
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
                            <option value="registrationDatetime">Tanggal Kunjungan</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="name">Nama Pasien</option>
                            <option value="destination">Tujuan</option>
                            <option value="polyclinicName">Poliklinik</option>
                            <option value="assuranceName">Asuransi</option>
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
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="EncounterCode">Kode Kunjungan</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="name">Nama Pasien</option>
                            <option value="destination">Tujuan</option>
                            <option value="polyclinicName">Poliklinik</option>
                            <option value="assuranceName">Asuransi</option>
                            <option value="status">Status</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari kunjungan...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check"></i> Tampilkan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($canCreateEncounter): ?>
<!-- Tambah Kunjungan -->
<div class="modal fade patient-scroll-form" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off" data-timezone="<?= patientEscape(encounterUserTimezone()->getName()) ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus"></i> Tambah Master Kunjungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= patientEscape($csrfToken) ?>">
                    <?php
                        $formData = [];
                        $formSuffix = '';
                        $formCanCreatePatient = $canCreatePatient;
                        include __DIR__ . '/FormKunjungan.php';
                    ?>
                    <div id="NotifikasiTambah"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($canCreatePatient): ?>
<!-- Tambah Pasien (lapisan di atas modal tambah kunjungan, form mengikuti fitur Pasien) -->
<div class="modal fade patient-scroll-form encounter-stacked-modal" id="ModalTambahPasien" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambahPasien" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus"></i> Tambah Master Pasien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= patientEscape(patientCsrfToken()) ?>">
                    <?php
                        $formData = [];
                        $formSuffix = '_pasien';
                        $formCanSearchNik = encounterHasAccess('Search Patient By NIK');
                        include __DIR__ . '/../Pasien/FormPasien.php';
                    ?>
                    <div id="NotifikasiTambahPasien"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambahPasien"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($canDetailEncounter): ?>
<!-- Detail Kunjungan (ringkas) -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Master Kunjungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetail"><div class="text-muted">Pilih data untuk melihat detail.</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-simpan btn-rounded" id="ButtonSelengkapnya" data-id="" disabled><i class="bi bi-arrows-fullscreen"></i> Selengkapnya</button>
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Detail Performer -->
<div class="modal fade" id="ModalDetailPerformer" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-badge"></i> Detail Performer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetailPerformer"><div class="text-muted">Memuat detail performer...</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canUpdateEncounter): ?>
<!-- Edit Kunjungan -->
<div class="modal fade patient-scroll-form" id="ModalEdit" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Master Kunjungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"><div class="text-muted">Memuat formulir edit...</div></div>
                    <div id="NotifikasiEdit"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonEdit"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canUpdateEncounter): ?>
<!-- Tambah/Edit Performer -->
<div class="modal fade" id="ModalPerformer" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesPerformer" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalPerformerTitle"><i class="bi bi-person-plus"></i> Tambah Performer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= patientEscape($csrfToken) ?>">
                    <input type="hidden" name="encounterId" id="performer_encounter_id" value="">
                    <input type="hidden" name="encounterPerformerId" id="performer_id" value="">
                    <div class="mb-3">
                        <label for="performerType" class="form-label">Peran <span class="text-danger">*</span></label>
                        <select name="performerType" id="performerType" class="form-select" required>
                            <?php foreach (encounterPerformerTypes() as $code => $label): ?>
                                <option value="<?= patientEscape($code) ?>"><?= patientEscape($code . ' - ' . $label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Satu kunjungan hanya memiliki satu DPJP (ATND).</small>
                        <div class="alert alert-info small mt-2 mb-0 d-none" id="performerLockNotice">
                            Kunjungan sudah terkirim ke SATUSEHAT: peran DPJP tidak dapat diubah, dan perubahan tenaga kesehatan akan diperbarui ke resource Encounter SATUSEHAT.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="performerPersonel" class="form-label">Tenaga Kesehatan <span class="text-danger">*</span></label>
                        <select name="medicalPersonelId" id="performerPersonel" class="form-select" required></select>
                    </div>
                    <div id="NotifikasiPerformer"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonPerformer"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hapus Performer -->
<div class="modal fade" id="ModalHapusPerformer" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusPerformer" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Performer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= patientEscape($csrfToken) ?>">
                    <input type="hidden" name="encounterId" id="hapus_performer_encounter_id" value="">
                    <input type="hidden" name="encounterPerformerId" id="hapus_performer_id" value="">
                    <div class="row g-2 mb-3">
                        <div class="col-5 small text-muted">Peran</div>
                        <div class="col-7 text-break" id="hapus_performer_type">-</div>
                        <div class="col-5 small text-muted">Nama</div>
                        <div class="col-7 text-break" id="hapus_performer_name">-</div>
                    </div>
                    <div class="alert alert-warning text-center mb-0">
                        Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini
                    </div>
                    <div id="NotifikasiHapusPerformer" class="mt-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapusPerformer"><i class="bi bi-trash"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (encounterHasAccess('Search Encounter By satuSehatCode')): ?>
<!-- Detail Encounter (SATUSEHAT) -->
<div class="modal fade" id="ModalDetailEncounter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-check"></i> Detail Encounter (SATUSEHAT)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetailEncounter"><div class="text-muted">Memuat data SATUSEHAT...</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canDeleteEncounter): ?>
<!-- Hapus Kunjungan -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Master Kunjungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"><div class="text-muted">Memuat data kunjungan...</div></div>
                    <div id="NotifikasiHapus"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapus"><i class="bi bi-trash"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Ekspor Kunjungan (sementara tanpa validasi izin akses khusus) -->
<div class="modal fade" id="ModalExport" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Kunjungan/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Ekspor Data Master Kunjungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center">
                    <b>Jumlah Data</b><br>
                    <h3 id="encounterExportCount">-</h3>
                    <div id="encounterExportNotice"></div>
                    <div class="alert alert-warning mt-3 mb-0">Semakin Besar Data, Maka Sistem Membutuhkan Waktu Lebih Lama</div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-download"></i> Unduh Excel</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($canListPatient): ?>
<!-- Detail Pasien (dari klik No.RM, memakai detail fitur Pasien) -->
<div class="modal fade" id="ModalDetailPasien" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-vcard"></i> Detail Master Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetailPasien"><div class="text-muted">Memuat detail pasien...</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

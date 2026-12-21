<?php
/**
 * ModalPasien.php
 * Markup seluruh modal fitur Master Pasien: filter, tambah, detail, edit, hapus,
 * ekspor, impor, riwayat kunjungan, dan detail IHS.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List Patient')) {
    return;
}

$canCreatePatient = patientHasAccess('Create Patient');
$canUpdatePatient = patientHasAccess('Update Patient');
$canDeletePatient = patientHasAccess('Delete Patient');
$canImportPatient = patientHasAccess('Import Patient');
$canExportPatient = patientHasAccess('Export Patient');
$canEncounterHistory = patientHasAccess('Riwayat Kunjungan');
$csrfToken = patientCsrfToken();
?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Master Pasien</h5>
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
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="name">Nama Pasien</option>
                            <option value="gender">Jenis Kelamin</option>
                            <option value="birthDate">Tanggal Lahir</option>
                            <option value="nik">NIK</option>
                            <option value="satuSehatCode">IHS</option>
                            <option value="isInfant">Kategori Bayi</option>
                            <option value="medicalRecordStatus">Status</option>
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
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="name">Nama Pasien</option>
                            <option value="nik">NIK</option>
                            <option value="satuSehatCode">IHS</option>
                            <option value="medicalRecordStatus">Status</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari pasien...">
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

<?php if ($canCreatePatient): ?>
<!-- Tambah Pasien -->
<div class="modal fade patient-scroll-form" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus"></i> Tambah Master Pasien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= patientEscape($csrfToken) ?>">
                    <?php
                        $formData = [];
                        $formSuffix = '';
                        $formCanSearchNik = patientHasAccess('Search Patient By NIK');
                        include __DIR__ . '/FormPasien.php';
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
<?php endif; ?>

<?php if ($canImportPatient): ?>
<!-- Impor Pasien -->
<div class="modal fade" id="ModalImport" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesImport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Impor Data Pasien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= patientEscape($csrfToken) ?>">
                    <ol class="small mb-3">
                        <li>Unduh template: <a href="_Page/Pasien/TemplatePasien.xlsx" download>TemplatePasien.xlsx</a>.</li>
                        <li>Isi data mulai baris ke-2. Kolom wajib: <b>No.RM</b>, <b>Nama</b>, <b>Gender</b> (L/P), <b>Tanggal Lahir</b> (YYYY-MM-DD).</li>
                        <li>No.RM, IHS, Email, No.Kontak, dan NIK tidak boleh duplikat. Pasien bayi wajib mengisi No.RM Ibu yang sudah terdaftar.</li>
                        <li>Wilayah (provinsi s.d. desa) tidak diimpor; lengkapi melalui menu edit.</li>
                    </ol>
                    <input type="file" name="file_import" id="file_import" class="d-none" accept=".xlsx,.xls">
                    <div class="dropzone-patient mb-3" id="patientImportDropzone" role="button" tabindex="0" data-default-text="Seret file Excel ke sini atau klik untuk memilih (maksimal 2 MB)">
                        <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                        <div class="patient-photo-text">Seret file Excel ke sini atau klik untuk memilih (maksimal 2 MB)</div>
                    </div>
                    <div id="NotifikasiImport" class="patient-import-results"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonImport"><i class="bi bi-upload"></i> Impor</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Detail Pasien -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Master Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetail"><div class="text-muted">Pilih data untuk melihat detail.</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php if ($canUpdatePatient): ?>
<!-- Edit Pasien -->
<div class="modal fade patient-scroll-form" id="ModalEdit" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Master Pasien</h5>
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

<?php if ($canDeletePatient): ?>
<!-- Hapus Pasien -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Master Pasien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"><div class="text-muted">Memuat data pasien...</div></div>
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

<?php if ($canExportPatient): ?>
<!-- Ekspor Pasien -->
<div class="modal fade" id="ModalExport" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Pasien/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Ekspor Data Master Pasien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center">
                    <b>Jumlah Data</b><br>
                    <h3 id="patientExportCount">-</h3>
                    <div id="patientExportNotice"></div>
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
<?php endif; ?>

<?php if ($canEncounterHistory): ?>
<!-- Riwayat Kunjungan -->
<div class="modal fade" id="ModalRiwayatKunjungan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-clock-history"></i> Riwayat Kunjungan Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormRiwayatKunjungan"><div class="text-muted">Memuat riwayat kunjungan...</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Detail IHS Pasien -->
<div class="modal fade" id="ModalIhs" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-check"></i> Detail IHS Pasien (SATUSEHAT)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormIhs"><div class="text-muted">Memuat data SATUSEHAT...</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

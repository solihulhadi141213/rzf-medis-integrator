<?php
/**
 * ModalIcd.php
 * Menyediakan modal filter, CRUD, dan proses transfer data ICD.
 */

require_once __DIR__ . '/Common.php';
$icdCsrf = icdEscape(icdCsrfToken());
?>
<!-- Modal filter ICD. -->
<div class="modal fade" id="ModalFilterIcd" tabindex="-1" aria-labelledby="ModalFilterIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <form id="FormFilterIcd" autocomplete="off">
                <input type="hidden" name="page_filter" id="icd_page_filter" value="1">
                <div class="modal-header"><h2 class="modal-title fs-5" id="ModalFilterIcdLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="icd_filter_limit">Jumlah baris</label>
                        <select class="form-select" id="icd_filter_limit" name="batas">
                            <option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="icd_filter_by">Cari berdasarkan</label>
                        <select class="form-select" id="icd_filter_by" name="keyword_by">
                            <option value="">Semua kolom</option><option value="kode">Kode</option><option value="long_des">Long Description</option><option value="short_des">Short Description</option><option value="icd">ICD</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="icd_filter_keyword">Kata kunci</label>
                        <input type="search" class="form-control" id="icd_filter_keyword" name="keyword" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="icd_filter_direction">Urutan</label>
                        <select class="form-select" id="icd_filter_direction" name="direction">
                            <option value="DESC" selected>Terbaru ke terlama</option><option value="ASC">Terlama ke terbaru</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Tampilkan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal tambah ICD. -->
<?php if (icdHasAccess('Create ICD')): ?>
<div class="modal fade" id="ModalTambahIcd" tabindex="-1" aria-labelledby="ModalTambahIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="FormTambahIcd" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $icdCsrf ?>">
                <div class="modal-header"><h2 class="modal-title fs-5" id="ModalTambahIcdLabel"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label" for="icd_add_kode">Kode <span class="text-danger">*</span></label><input type="text" class="form-control" id="icd_add_kode" name="kode" maxlength="50" required></div>
                    <div class="mb-3"><label class="form-label" for="icd_add_long_des"><i>Long Description</i> <span class="text-danger">*</span></label><textarea class="form-control" id="icd_add_long_des" name="long_des" maxlength="255" rows="3" required></textarea></div>
                    <div class="mb-3"><label class="form-label" for="icd_add_short_des"><i>Short Description</i> <span class="text-danger">*</span></label><textarea class="form-control" id="icd_add_short_des" name="short_des" maxlength="255" rows="3" required></textarea></div>
                    <div class="mb-3"><label class="form-label" for="icd_add_type"><i>ICD</i> <span class="text-danger">*</span></label><select class="form-select" id="icd_add_type" name="icd" required><option value="">Pilih versi ICD</option><option value="ICD9">ICD9</option><option value="ICD10">ICD10</option><option value="ICD11">ICD11</option></select></div>
                    <div class="alert d-none mb-0" id="icd_add_error" role="alert"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="icd_add_submit"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal detail ICD. -->
<div class="modal fade" id="ModalDetailIcd" tabindex="-1" aria-labelledby="ModalDetailIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalDetailIcdLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="icd_detail_body"><div class="text-center text-muted">Pilih data untuk melihat detail.</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal edit ICD. -->
<?php if (icdHasAccess('Update ICD')): ?>
<div class="modal fade" id="ModalEditIcd" tabindex="-1" aria-labelledby="ModalEditIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalEditIcdLabel"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="icd_edit_body"><div class="text-center text-muted">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="icd_edit_submit" form="FormEditIcd" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan Perubahan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>
<?php endif; ?>

<!-- Modal hapus ICD. -->
<?php if (icdHasAccess('Delete ICD')): ?>
<div class="modal fade" id="ModalHapusIcd" tabindex="-1" aria-labelledby="ModalHapusIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form id="FormHapusIcd">
            <input type="hidden" name="csrf_token" value="<?= $icdCsrf ?>"><input type="hidden" name="id_icd" id="icd_delete_id">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalHapusIcdLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><div id="icd_delete_detail"><div class="text-center text-muted">Memuat data...</div></div><div class="alert alert-warning mt-3 mb-0">Data yang dihapus tidak dapat dikembalikan. Apakah Anda yakin akan menghapus data ini?</div><div class="alert alert-danger d-none mt-3 mb-0" id="icd_delete_error" role="alert"></div></div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger btn-rounded" id="icd_delete_submit" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button></div>
        </form>
    </div></div>
</div>
<?php endif; ?>

<!-- Modal export ICD. -->
<div class="modal fade" id="ModalExportIcd" tabindex="-1" aria-labelledby="ModalExportIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalExportIcdLabel"><i class="bi bi-download" aria-hidden="true"></i> Export Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><p class="mb-2">Total baris data: <strong id="icd_export_count">Menghitung...</strong></p><div class="alert alert-warning mb-0">Semakin Banyak Data Yang Di Eksport Maka Sistem Membutuhkan Waktu Lebih Lama.</div><div class="alert alert-danger d-none mt-3 mb-0" id="icd_export_error" role="alert"></div></div>
        <div class="modal-footer"><a class="btn btn-simpan btn-rounded" id="icd_export_download" href="_Page/Icd/ProsesExportIcd.php"><i class="bi bi-download" aria-hidden="true"></i> Download Excel</a><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal import ICD. -->
<?php if (icdHasAccess('Create ICD')): ?>
<div class="modal fade" id="ModalImportIcd" tabindex="-1" aria-labelledby="ModalImportIcdLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form id="FormImportIcd" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $icdCsrf ?>">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalImportIcdLabel"><i class="bi bi-upload" aria-hidden="true"></i> Import Referensi ICD</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <ol class="mb-3">
                    <li>Gunakan template Excel <a href="_Page/Icd/TemplateIcd.xlsx" target="_blank" rel="noopener">TemplateIcd.xlsx</a>.</li>
                    <li>Isi kolom Kode, Long Description, Short Description, dan ICD. Jangan mengubah urutan header.</li>
                    <li>Pilih berkas dengan format <code>.xlsx</code> berukuran maksimal 2 MB. Jika lebih besar, pecah data menjadi beberapa berkas.</li>
                </ol>
                <input type="file" class="d-none" id="icd_import_file" name="file_icd" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                <div class="icd-dropzone" role="button" tabindex="0" data-icd-dropzone="icd_import_file"><i class="bi bi-cloud-arrow-up fs-3" aria-hidden="true"></i><span>Klik atau jatuhkan file Excel di sini</span><small class="text-muted">Format .xlsx, maksimal 2 MB</small><span class="small mt-1" id="icd_import_filename">Belum ada file dipilih</span></div>
                <div class="alert alert-danger d-none mt-3 mb-0" id="icd_import_error" role="alert"></div>
                <div class="mt-3 icd-import-results" id="icd_import_results"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="icd_import_submit"><i class="bi bi-upload" aria-hidden="true"></i> Import</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </form>
    </div></div>
</div>
<?php endif; ?>

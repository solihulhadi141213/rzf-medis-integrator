<?php
/**
 * ModalWilayah.php
 * Menyediakan modal pencarian, data manual, export, dan import wilayah.
 */

require_once __DIR__ . '/Common.php';
$wilayahCsrf = wilayahEscape(wilayahCsrfToken());
?>
<!-- Modal pencarian global wilayah. -->
<div class="modal fade" id="ModalCariWilayah" tabindex="-1" aria-labelledby="ModalCariWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form id="FormCariWilayah" autocomplete="off"><input type="hidden" name="csrf_token" value="<?= $wilayahCsrf ?>">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalCariWilayahLabel"><i class="bi bi-search" aria-hidden="true"></i> Cari Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <label class="form-label" for="wilayah_search_keyword">Nama wilayah atau kode BPS</label>
                <div class="input-group"><input type="search" class="form-control" id="wilayah_search_keyword" name="keyword" maxlength="100" required placeholder="Contoh: Jawa Barat atau 32"><button type="submit" class="btn btn-simpan btn-rounded" id="wilayah_search_button"><i class="bi bi-search" aria-hidden="true"></i> Cari</button></div>
                <div class="mt-3" id="wilayah_search_results"><div class="text-muted">Masukkan kata kunci untuk mencari semua tingkat wilayah.</div></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </form>
    </div></div>
</div>

<!-- Modal tambah wilayah di tingkat yang sedang dipilih. -->
<div class="modal fade" id="ModalTambahWilayah" tabindex="-1" aria-labelledby="ModalTambahWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered wilayah-form-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalTambahWilayahLabel"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="wilayah_add_form_container"><div class="text-center text-muted">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="wilayah_add_submit" form="ProsesTambahWilayah" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal edit mempertahankan hubungan induk data. -->
<div class="modal fade" id="ModalEditWilayah" tabindex="-1" aria-labelledby="ModalEditWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered wilayah-form-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalEditWilayahLabel"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="wilayah_edit_form_container"><div class="text-center text-muted">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="wilayah_edit_submit" form="ProsesEditWilayah" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan Perubahan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal detail informasi sampai hierarki induk. -->
<div class="modal fade" id="ModalDetailWilayah" tabindex="-1" aria-labelledby="ModalDetailWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalDetailWilayahLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="wilayah_detail_body"><div class="text-center text-muted">Memuat detail...</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal hapus menampilkan detail dan dampak data turunan. -->
<div class="modal fade" id="ModalHapusWilayah" tabindex="-1" aria-labelledby="ModalHapusWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content"><form id="FormHapusWilayah">
        <input type="hidden" name="csrf_token" value="<?= $wilayahCsrf ?>"><input type="hidden" name="level" id="wilayah_delete_level"><input type="hidden" name="id" id="wilayah_delete_id">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalHapusWilayahLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><div id="wilayah_delete_detail"><div class="text-center text-muted">Memuat pratinjau...</div></div><div class="alert alert-warning mt-3 mb-0" role="alert">Data yang sudah dihapus tidak dapat dikembalikan. Data wilayah di bawahnya akan ikut terhapus. Apakah Anda yakin akan menghapus data ini?</div><div class="alert alert-danger d-none mt-3 mb-0" id="wilayah_delete_error" role="alert"></div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-danger btn-rounded wilayah-modal-action" id="wilayah_delete_submit" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button><button type="button" class="btn btn-batal btn-rounded wilayah-modal-action" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button></div>
    </form></div></div>
</div>

<!-- Modal export berdasarkan seluruh data desa/kelurahan. -->
<div class="modal fade" id="ModalExportWilayah" tabindex="-1" aria-labelledby="ModalExportWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalExportWilayahLabel"><i class="bi bi-download" aria-hidden="true"></i> Export Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><p class="mb-0">Data desa/kelurahan yang akan diexport: <strong id="wilayah_export_count">Menghitung...</strong> baris.</p><p class="small text-muted mt-2 mb-0">Export ini juga dapat digunakan sebagai template import.</p><div class="alert alert-danger d-none mt-3 mb-0" id="wilayah_export_error" role="alert"></div></div>
        <div class="modal-footer"><a class="btn btn-simpan btn-rounded" id="wilayah_export_download" href="_Page/Wilayah/ExportWilayah.php"><i class="bi bi-download" aria-hidden="true"></i> Download Excel</a><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal import menggunakan template hasil export dan status per baris. -->
<div class="modal fade" id="ModalImportWilayah" tabindex="-1" aria-labelledby="ModalImportWilayahLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered wilayah-import-dialog"><div class="modal-content">
        <form id="FormImportWilayah" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= $wilayahCsrf ?>">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalImportWilayahLabel"><i class="bi bi-upload" aria-hidden="true"></i> Import Wilayah</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="alert alert-info"><p class="mb-2">Gunakan template Excel dengan kolom: No, Provinsi, BPS Provinsi, Kabupaten, BPS Kabupaten, Kecamatan, BPS Kecamatan, Desa, BPS Desa.</p><a class="btn btn-sm btn-outline-primary" href="_Page/Wilayah/TemplateWilayah.php"><i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>Download Template</a></div>
                <input type="file" class="d-none" id="wilayah_import_file" name="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                <div class="wilayah-dropzone" role="button" tabindex="0" data-wilayah-dropzone="wilayah_import_file"><i class="bi bi-cloud-arrow-up fs-3" aria-hidden="true"></i><span class="d-block">Klik atau jatuhkan file Excel di sini</span><small class="text-muted">Format .xlsx, maksimal 20 MB</small><span class="d-block small mt-1" id="wilayah_import_filename">Belum ada file dipilih</span></div>
                <div class="alert alert-danger d-none mt-3 mb-0" id="wilayah_import_error" role="alert"></div>
                <div class="mt-3" id="wilayah_import_results"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="wilayah_import_submit"><i class="bi bi-upload" aria-hidden="true"></i> Import</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </form>
    </div></div>
</div>

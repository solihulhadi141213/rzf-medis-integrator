<?php
/**
 * ModalInpatient.php
 * Menyediakan modal pencarian, tambah, detail, edit, hapus, dan export rawat inap.
 */

require_once __DIR__ . '/Common.php';
$csrf = inpatientEscape(inpatientCsrfToken());
?>
<div class="modal fade" id="ModalCariInpatient" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <form id="FormCariInpatient" autocomplete="off"><input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <div class="modal-header"><h2 class="modal-title fs-5"><i class="bi bi-search me-2"></i>Cari Rawat Inap</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><label class="form-label" for="inpatient_search_keyword">Kata kunci kelas, ruangan, atau tempat tidur</label><input type="search" class="form-control" id="inpatient_search_keyword" name="keyword" maxlength="100" placeholder="Contoh: Mawar atau BED-01"></div>
            <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="inpatient_search_submit"><i class="bi bi-search me-1"></i>Cari</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Tutup</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="ModalTambahInpatient" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5"><i class="bi bi-plus-lg me-2"></i>Tambah Data Inpatient</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="inpatient_add_form_container"><div class="text-muted text-center">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" form="ProsesTambahInpatient" class="btn btn-simpan btn-rounded" id="inpatient_add_submit" disabled><i class="bi bi-save me-1"></i>Simpan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Batal</button></div>
    </div></div>
</div>

<div class="modal fade" id="ModalEditInpatient" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5"><i class="bi bi-pencil-square me-2"></i>Edit Data Inpatient</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="inpatient_edit_form_container"><div class="text-muted text-center">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" form="ProsesEditInpatient" class="btn btn-simpan btn-rounded" id="inpatient_edit_submit" disabled><i class="bi bi-save me-1"></i>Simpan Perubahan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Batal</button></div>
    </div></div>
</div>

<div class="modal fade" id="ModalDetailInpatient" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5"><i class="bi bi-info-circle me-2"></i>Detail Data Inpatient</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="inpatient_detail_body"><div class="text-muted text-center">Memuat detail...</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Tutup</button></div>
    </div></div>
</div>

<div class="modal fade" id="ModalHapusInpatient" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5"><i class="bi bi-trash me-2"></i>Hapus Data Inpatient</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="inpatient_delete_body"><div class="text-muted text-center">Memuat pratinjau...</div></div>
        <div class="modal-footer"><button type="submit" form="ProsesHapusInpatient" class="btn btn-danger btn-rounded" id="inpatient_delete_submit" disabled><i class="bi bi-trash me-1"></i>Hapus</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Batal</button></div>
    </div></div>
</div>

<div class="modal fade" id="ModalExportInpatient" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5"><i class="bi bi-download me-2"></i>Export Data Inpatient</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body text-center"><p class="mb-1">Jumlah Data</p><h3 id="inpatient_export_count">0</h3><div class="alert alert-danger d-none mt-3 mb-0" id="inpatient_export_error"></div></div>
        <div class="modal-footer"><a class="btn btn-simpan btn-rounded" id="inpatient_export_download" href="#"><i class="bi bi-download me-1"></i>Download Excel</a><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle me-1"></i>Tutup</button></div>
    </div></div>
</div>

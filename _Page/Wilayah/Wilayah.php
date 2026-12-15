<?php
/**
 * Wilayah.php
 * Menampilkan navigasi dan data referensi wilayah bertingkat.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses halaman dan token ----------
if (!wilayahHasAccess('List Province')) {
    include '_Page/Error/NoAccess.php';
    return;
}
$csrf = wilayahEscape(wilayahCsrfToken());
?>
<section id="ViewWilayah" data-feature-view="wilayah">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="index.php?Page=Wilayah">Referensi Wilayah</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb"><span>Referensi</span><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="current">Wilayah</span></nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="dropdown">
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="dropdown" aria-label="Export atau import wilayah"><i class="bi bi-filetype-xlsx me-1" aria-hidden="true"></i>Export / Import</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if (wilayahHasAccess('Export Region')): ?><li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalExportWilayah"><i class="bi bi-download me-2" aria-hidden="true"></i>Export data</button></li><?php endif; ?>
                    <?php if (wilayahHasAccess('Import Region')): ?><li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalImportWilayah"><i class="bi bi-upload me-2" aria-hidden="true"></i>Import data</button></li><?php endif; ?>
                </ul>
            </div>
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalCariWilayah" title="Cari nama atau kode BPS wilayah"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari Wilayah</button>
        </div>
    </div>

    <ul class="nav nav-tabs wilayah-tabs mb-3" id="wilayahTabs" role="tablist">
        <li class="nav-item" role="presentation"><button type="button" class="nav-link active" data-level="province" role="tab" aria-selected="true">Provinsi</button></li>
        <li class="nav-item d-none" role="presentation" data-tab-level="city"><button type="button" class="nav-link" data-level="city" role="tab" aria-selected="false" disabled>Kabupaten/Kota</button></li>
        <li class="nav-item d-none" role="presentation" data-tab-level="district"><button type="button" class="nav-link" data-level="district" role="tab" aria-selected="false" disabled>Kecamatan</button></li>
        <li class="nav-item d-none" role="presentation" data-tab-level="village"><button type="button" class="nav-link" data-level="village" role="tab" aria-selected="false" disabled>Desa/Kelurahan</button></li>
    </ul>

    <div class="card app-card allergen-card">
        <div class="card-header app-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div><h2 class="card-title app-card-title mb-0" id="wilayah_table_title">Data Provinsi</h2><small class="text-muted" id="wilayah_context"></small></div>
            <button type="button" class="btn toolbar-btn toolbar-btn-primary" id="wilayah_add_button" data-bs-toggle="modal" data-bs-target="#ModalTambahWilayah"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Provinsi</button>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap wilayah-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light"><tr><th scope="col" class="text-center">No</th><th scope="col">Nama Wilayah</th><th scope="col">Kode BPS</th><th scope="col" class="text-center">Opsi</th></tr></thead>
                    <tbody id="tabel_wilayah"><tr><td colspan="4" class="text-center text-muted py-4">Memuat data wilayah...</td></tr></tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer"><div class="row align-items-center g-2"><div class="col-6"><small id="wilayah_page_info" class="text-muted">0 / 0</small></div><div class="col-6 d-flex justify-content-end gap-2"><button type="button" class="btn btn-page-nav" id="wilayah_previous_page" aria-label="Halaman sebelumnya" disabled><i class="bi bi-chevron-left" aria-hidden="true"></i></button><button type="button" class="btn btn-page-nav" id="wilayah_next_page" aria-label="Halaman berikutnya" disabled><i class="bi bi-chevron-right" aria-hidden="true"></i></button></div></div></div>
    </div>
</section>
<input type="hidden" id="wilayah_csrf" value="<?= $csrf ?>">

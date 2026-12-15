<?php
/**
 * Icd.php
 * Menampilkan halaman pengelolaan referensi ICD.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('List ICD')) {
    include '_Page/Error/NoAccess.php';
    return;
}

$csrf = icdEscape(icdCsrfToken());
?>
<section id="ViewIcd" data-feature-view="icd">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="index.php?Page=icd">Referensi ICD</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Referensi</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">ICD</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if (icdHasAccess('Create ICD')): ?>
                <div class="dropdown">
                    <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="dropdown" aria-label="Ekspor atau impor data ICD">
                        <i class="bi bi-filetype-xlsx me-1" aria-hidden="true"></i>Export / Import
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalExportIcd"><i class="bi bi-download me-2" aria-hidden="true"></i>Export data</button></li>
                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalImportIcd"><i class="bi bi-upload me-2" aria-hidden="true"></i>Import data</button></li>
                    </ul>
                </div>
            <?php else: ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalExportIcd">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Export
                </button>
            <?php endif; ?>
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilterIcd" title="Filter data ICD">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <?php if (icdHasAccess('Create ICD')): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambahIcd" title="Tambah referensi ICD">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah ICD
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card app-card icd-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Data Referensi ICD</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No</th>
                            <th scope="col">Kode</th>
                            <th scope="col"><i>Long Description</i></th>
                            <th scope="col"><i>Short Description</i></th>
                            <th scope="col"><i>ICD</i></th>
                            <th scope="col" class="text-center">Opsi</th>
                        </tr>
                    </thead>
                    <tbody id="tabel_icd">
                        <tr><td colspan="6" class="text-center text-muted py-4">Memuat data ICD...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="icd_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="icd_previous_page" aria-label="Halaman sebelumnya" disabled><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-page-nav" id="icd_next_page" aria-label="Halaman berikutnya" disabled><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>
    </div>
</section>
<input type="hidden" id="icd_csrf" value="<?= $csrf ?>">

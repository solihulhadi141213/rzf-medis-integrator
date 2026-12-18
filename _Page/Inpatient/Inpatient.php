<?php
/**
 * Inpatient.php
 * Menampilkan master data kelas, ruangan, dan tempat tidur rawat inap.
 */

require_once __DIR__ . '/Common.php';

if (!inpatientHasAccess('List Class')) {
    include '_Page/Error/NoAccess.php';
    return;
}

$csrf = inpatientEscape(inpatientCsrfToken());
?>
<section id="ViewInpatient" data-feature-view="inpatient">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="index.php?Page=Inpatient">Ruang Inap</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb"><span>Referensi</span><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="current">Ruang Inap</span></nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" id="inpatientExportButton"><i class="bi bi-download me-1" aria-hidden="true"></i>Export</button>
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalCariInpatient"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" id="inpatientTabs" role="tablist">
        <li class="nav-item" role="presentation"><button type="button" class="nav-link active" data-level="class" role="tab" aria-selected="true">Kelas Rawat Inap</button></li>
        <li class="nav-item d-none" role="presentation" data-tab-level="room"><button type="button" class="nav-link" data-level="room" role="tab" aria-selected="false" disabled>Ruang Rawat</button></li>
        <li class="nav-item d-none" role="presentation" data-tab-level="bed"><button type="button" class="nav-link" data-level="bed" role="tab" aria-selected="false" disabled>Tempat Tidur</button></li>
    </ul>

    <div class="card app-card inpatient-card">
        <div class="card-header app-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h2 class="card-title app-card-title mb-0" id="inpatient_table_title">Data Kelas Rawat Inap</h2>
                <small class="text-muted" id="inpatient_context"></small>
            </div>
            <button type="button" class="btn toolbar-btn toolbar-btn-primary" id="inpatient_add_button"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kelas Inap</button>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light" id="inpatient_table_head"></thead>
                    <tbody id="tabel_inpatient"><tr><td colspan="6" class="text-center text-muted py-4">Memuat data rawat inap...</td></tr></tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="inpatient_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="inpatient_previous_page" disabled><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-page-nav" id="inpatient_next_page" disabled><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>
    </div>
</section>
<input type="hidden" id="inpatient_csrf" value="<?= $csrf ?>">

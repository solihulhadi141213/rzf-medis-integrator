<?php
/**
 * Pasien.php
 * Halaman utama Master Pasien: toolbar, tabel data, dan paging.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List Patient')) {
    include __DIR__ . '/../Error/NoAccess.php';
    return;
}

$canCreatePatient = patientHasAccess('Create Patient');
$canImportPatient = patientHasAccess('Import Patient');
$canExportPatient = patientHasAccess('Export Patient');
?>
<section id="ViewPasien" data-feature-view="patient">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Pasien</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Master</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Pasien</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?php if ($canImportPatient): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalImport" title="Impor data pasien dari Excel">
                    <i class="bi bi-upload me-1" aria-hidden="true"></i>Impor
                </button>
            <?php endif; ?>
            <?php if ($canExportPatient): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalExport" title="Ekspor data pasien">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Ekspor
                </button>
            <?php endif; ?>
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <?php if ($canCreatePatient): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah pasien">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Pasien
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card app-card patient-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Master Pasien</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center"><b>No</b></th>
                            <th scope="col"><b>No.RM</b></th>
                            <th scope="col"><b>Nama Pasien</b></th>
                            <th scope="col" class="text-center"><b>Jenis Kelamin</b></th>
                            <th scope="col"><b>Usia</b></th>
                            <th scope="col"><b>NIK/KTP</b></th>
                            <th scope="col"><b>IHS</b></th>
                            <th scope="col"><b>Bayi</b></th>
                            <th scope="col"><b>Status</b></th>
                            <th scope="col" class="text-center"><b>Opsi</b></th>
                        </tr>
                    </thead>
                    <tbody id="tabel_pasien">
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Memuat data pasien...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="pasien_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="pasien_previous_page" aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="pasien_next_page" aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

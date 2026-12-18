<?php
require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    include __DIR__ . '/../Error/NoAccess.php';
    return;
}

$canCreate = medicalPersonelHasAccess('Create Medical Personel');
$canUpdate = medicalPersonelHasAccess('Update Medical Personel');
$canDelete = medicalPersonelHasAccess('Delete Medical Personel');
$canSearchPractitioner = medicalPersonelHasAccess('Search Medical Personel By NIK');
$csrfToken = medicalPersonelCsrfToken();
$totalMedicalPersonel = 0;
try {
    $totalMedicalPersonel = (int)$Conn->query('SELECT COUNT(*) FROM medical_personel')->fetchColumn();
} catch (Throwable $exception) {
    error_log('[MedicalPersonel count] ' . $exception->getMessage());
}
?>
<section id="ViewMedicalPersonel" data-feature-view="medical-personel">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Tenaga Medis</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Master</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Tenaga Medis</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalExport" title="Ekspor data tenaga medis">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Ekspor
            </button>
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <?php if ($canCreate): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah tenaga medis">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Tenaga Medis
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card app-card medical-personel-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Master Tenaga Medis</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center"><b>No</b></th>
                            <th scope="col"><b>Kategori Praktisi</b></th>
                            <th scope="col"><b>Nama Praktisi</b></th>
                            <th scope="col"><b>NIK</b></th>
                            <th scope="col"><b>Jenis Kelamin</b></th>
                            <th scope="col"><b>ID Practitioner</b></th>
                            <th scope="col" class="text-center"><b>Opsi</b></th>
                        </tr>
                    </thead>
                    <tbody id="tabel_medical_personel">
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Memuat data tenaga medis...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="medical_personel_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="medical_personel_previous_page" aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="medical_personel_next_page" aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
include __DIR__ . '/ModalMedicalPersonel.php';
?>

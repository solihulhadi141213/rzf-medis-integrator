<?php
/**
 * Features.php
 * Menampilkan katalog kode fitur dan aksi yang diizinkan untuk akun.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!featureHasAccess('List Kode Fitur')) {
    include '_Page/Error/NoAccess.php';
    return;
}

// ---------- Data halaman ----------
$csrf = featureEscape(featureCsrfToken());
try {
    $categories = featureGetCategories();
} catch (Throwable $exception) {
    $categories = [];
}
?>
<section id="ViewFeatures" data-feature-view="features">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Kode Fitur</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Sistem</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Kode Fitur</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilterFeatures" title="Filter kode fitur">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <?php if (featureHasAccess('Create Kode Fitur')): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambahFeatures" title="Tambah kode fitur">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kode Fitur
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="alert alert-info py-2" role="note">
        Halaman ini mengelola katalog pada tabel runtime <code>service_feature</code>. Perubahan tidak menyinkronkan otomatis <code>DB/service_feature.json</code>.
    </div>

    <div class="card app-card allergen-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Daftar Kode Fitur</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap features-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No</th>
                            <th scope="col">Kode Fitur</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Deskripsi</th>
                            <th scope="col" class="text-center">Opsi</th>
                        </tr>
                    </thead>
                    <tbody id="tabel_features">
                        <tr><td colspan="5" class="text-center text-muted py-4">Memuat kode fitur...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="features_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="features_previous_page" aria-label="Halaman sebelumnya" disabled>
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="features_next_page" aria-label="Halaman berikutnya" disabled>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<input type="hidden" id="features_csrf" value="<?= $csrf ?>">
<datalist id="features_category_options">
    <?php foreach ($categories as $category): ?>
        <option value="<?= featureEscape($category) ?>"></option>
    <?php endforeach; ?>
</datalist>

<?php
/**
 * AccountLevel.php
 * Menampilkan daftar dan aksi pengelolaan Level Akses.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses halaman ----------
if (!accountLevelHasAccess('List Account Level')) {
    include '_Page/Error/NoAccess.php';
    return;
}

// ---------- Data awal halaman ----------
$csrf = accountLevelEscape(accountLevelCsrfToken());
?>
<section id="ViewAccountLevel" data-feature-view="account-level">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Level Akses</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Sistem</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Level Akses</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilterAccountLevel" title="Filter level akses">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <?php if (accountLevelHasAccess('Create Account Level')): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambahAccountLevel" title="Tambah level akses">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Level Akses
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card app-card allergen-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Data Level Akses</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap account-level-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No</th>
                            <th scope="col">Nama Level</th>
                            <th scope="col">Deskripsi</th>
                            <th scope="col" class="text-center">Jumlah Akun</th>
                            <th scope="col" class="text-center">Opsi</th>
                        </tr>
                    </thead>
                    <tbody id="tabel_account_level">
                        <tr><td colspan="5" class="text-center text-muted py-4">Memuat data level akses...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6">
                    <small id="account_level_page_info" class="text-muted">0 / 0</small>
                </div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="account_level_previous_page" aria-label="Halaman sebelumnya" disabled>
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="account_level_next_page" aria-label="Halaman berikutnya" disabled>
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<input type="hidden" id="account_level_csrf" value="<?= $csrf ?>">

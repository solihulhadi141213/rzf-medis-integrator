<?php
// Membatasi halaman API Key untuk pengguna yang memiliki izin daftar kredensial.
if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Credential')):
    include '_Page/Error/NoAccess.php';
else:
    if (empty($_SESSION['csrf_api_key'])) {
        $_SESSION['csrf_api_key'] = bin2hex(random_bytes(32));
    }
    $apiKeyCsrf = htmlspecialchars((string) $_SESSION['csrf_api_key'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section id="ViewApiKey" data-feature-view="api-key">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Pengaturan API Key</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb"><span>Setting</span><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="current">API Key</span></nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilterApiKey"><i class="bi bi-search me-1" aria-hidden="true"></i>Filter</button>
            <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalFormApiKey"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah API Key</button>
        </div>
    </div>

    <div class="card app-card allergen-card">
        <div class="card-header app-card-header"><h2 class="card-title app-card-title mb-0">Data API Key</h2></div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light"><tr><th class="text-center">No</th><th>Nama API</th><th>Client ID</th><th class="text-center">Status</th><th class="text-center">Opsi</th></tr></thead>
                    <tbody id="tabel_api_key"><tr><td colspan="5" class="text-center text-muted py-4">Memuat data API Key...</td></tr></tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer"><div class="row align-items-center g-2">
            <div class="col-6"><small id="api_key_page_info" class="text-muted">0 / 0</small></div>
            <div class="col-6 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-page-nav" id="api_key_previous_page" aria-label="Halaman sebelumnya" disabled><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <button type="button" class="btn btn-page-nav" id="api_key_next_page" aria-label="Halaman berikutnya" disabled><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
        </div></div>
    </div>
</section>
<input type="hidden" id="api_key_csrf" value="<?= $apiKeyCsrf ?>">
<?php endif; ?>

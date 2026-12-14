<?php
require_once __DIR__ . '/Common.php';

if (!emailGatewayHasAccess()) {
    include '_Page/Error/NoAccess.php';
    exit;
}
?>
<section id="ViewEmailGateway" data-feature-view="email-gateway">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Email Gateway</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span><i>Setting</i></span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Email Gateway</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilterEmailGateway" title="Filter data email gateway">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalFormEmailGateway" title="Tambah email gateway">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah <i>Email</i> Gateway
            </button>
        </div>
    </div>

    <div class="card app-card allergen-card email-gateway-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Data Email Gateway</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap email-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center"><b>No</b></th>
                            <th scope="col"><b>Email Gateway</b></th>
                            <th scope="col"><b>Nama Pengirim</b></th>
                            <th scope="col"><b>URL Provider</b></th>
                            <th scope="col" class="text-center"><b><i>Port</i></b></th>
                            <th scope="col" class="text-center"><b>Status</b></th>
                            <th scope="col" class="text-center"><b>Opsi</b></th>
                        </tr>
                    </thead>
                    <tbody id="tabel_email_gateway">
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Memuat data email gateway...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6">
                    <small id="email_page_info" class="text-muted">0 / 0</small>
                </div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="email_previous_page" aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="email_next_page" aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

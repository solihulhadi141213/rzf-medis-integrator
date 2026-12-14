<?php
// Memastikan pengguna memiliki izin untuk mengelola kredensial SATUSEHAT.
if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'Satusehat')):
    include '_Page/Error/NoAccess.php';
else:
    if (empty($_SESSION['csrf_satusehat'])) {
        $_SESSION['csrf_satusehat'] = bin2hex(random_bytes(32));
    }
?>
<section id="ViewSatuSehat" data-feature-view="satusehat">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Pengaturan Kredensial <i>SATUSEHAT</i></a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Setting</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current"><i>SATUSEHAT</i></span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilterSatuSehat" title="Filter kredensial SATUSEHAT">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalFormSatuSehat" title="Tambah kredensial SATUSEHAT">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kredensial
            </button>
        </div>
    </div>

    <div class="card app-card allergen-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Data Kredensial <i>SATUSEHAT</i></h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap satusehat-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center"><b>No</b></th>
                            <th scope="col"><b>Nama Kredensial</b></th>
                            <th scope="col"><b><i>Base URL</i></b></th>
                            <th scope="col"><b><i>Organization ID</i></b></th>
                            <th scope="col" class="text-center"><b>Status</b></th>
                            <th scope="col" class="text-center"><b>Opsi</b></th>
                        </tr>
                    </thead>
                    <tbody id="tabel_satusehat">
                        <tr><td colspan="6" class="text-center text-muted py-4">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="satusehat_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="satusehat_previous_page" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                    <button type="button" class="btn btn-page-nav" id="satusehat_next_page" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

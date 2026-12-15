<?php
    if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Body Site')):
        include "_Page\\Error\\NoAccess.php";
    else:
?>
    <section id="ViewBodySite" data-feature-view="body-site">
        <div class="page-header page-header-app">
            <div>
                <h1 class="page-title">
                    <a href="">Body Site</a>
                </h1>
                <nav class="page-breadcrumb" aria-label="Breadcrumb">
                    <span>Referensi</span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span class="current">Body Site</span>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="dropdown">
                    <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="dropdown" aria-label="Impor atau ekspor data">
                        <i class="bi bi-filetype-xlsx me-1" aria-hidden="true"></i>Impor / Ekspor
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalDownload">
                                <i class="bi bi-download me-2" aria-hidden="true"></i>Ekspor data
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalUpload">
                                <i class="bi bi-upload me-2" aria-hidden="true"></i>Impor data
                            </button>
                        </li>
                    </ul>
                </div>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
                </button>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah data">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Body Site
                </button>
            </div>
        </div>

        <div class="card app-card body-site-card">
            <div class="card-header app-card-header" style="border: none;">
                <h2 class="card-title app-card-title mb-0">Data Body Site</h2>
            </div>
            <div class="card-body app-card-body" style="border: none;">
                <div class="table-responsive app-table-wrap">
                    <table class="table table-hover table-sm align-middle mb-0 app-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center"><b>No</b></th>
                                <th scope="col"><b>Nama Body Site</b></th>
                                <th scope="col"><b><i>Display</i></b></th>
                                <th scope="col"><b><i>Code</i></b></th>
                                <th scope="col"><b><i>System</i></b></th>
                                <th scope="col" class="text-center"><b>Opsi</b></th>
                            </tr>
                        </thead>
                        <tbody id="tabel_body_site">
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Memuat data body site...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer app-card-footer" style="border: none;">
                <div class="row align-items-center g-2">
                    <div class="col-6">
                        <small id="page_info" class="text-muted">0 / 0</small>
                    </div>
                    <div class="col-6 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-page-nav" id="previous_page" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-page-nav" id="next_page" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

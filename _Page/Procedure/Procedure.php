<?php
    if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Procedure Reference')):
        include "_Page\\Error\\NoAccess.php";
    else:
?>
    <section id="ViewProcedure" data-feature-view="procedure">
        <div class="page-header page-header-app">
            <div>
                <h1 class="page-title">
                    <a href="">Referensi Tindakan</a>
                </h1>
                <nav class="page-breadcrumb" aria-label="Breadcrumb">
                    <span>Referensi</span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span class="current">Referensi Tindakan</span>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="dropdown">
                    <button type="button" class="btn toolbar-btn toolbar-btn-muted dropdown-toggle" id="btnExportImport" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Export atau Impor data">
                        <i class="bi bi-download me-1" aria-hidden="true"></i>Export/Import
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="btnExportImport">
                        <li><button class="dropdown-item" type="button" id="btnExportAction" data-bs-toggle="modal" data-bs-target="#ModalExport"><i class="bi bi-download me-2" aria-hidden="true"></i>Export</button></li>
                        <li><button class="dropdown-item" type="button" id="btnImportAction" data-bs-toggle="modal" data-bs-target="#ModalImport"><i class="bi bi-upload me-2" aria-hidden="true"></i>Import</button></li>
                    </ul>
                </div>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
                </button>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah data">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Tindakan
                </button>
            </div>
        </div>

        <div class="card app-card procedure-card">
            <div class="card-header app-card-header" style="border: none;">
                <h2 class="card-title app-card-title mb-0">Data Referensi Tindakan</h2>
            </div>
            <div class="card-body app-card-body" style="border: none;">
                <div class="table-responsive app-table-wrap">
                    <table class="table table-hover table-sm align-middle mb-0 app-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center"><b>No</b></th>
                                <th scope="col"><b>Kategori</b></th>
                                <th scope="col"><b>Tindakan</b></th>
                                <th scope="col"><b>Body Site</b></th>
                                <th scope="col"><b>ICD9</b></th>
                                <th scope="col" class="text-center"><b>Status</b></th>
                                <th scope="col" class="text-center"><b>Opsi</b></th>
                            </tr>
                        </thead>
                        <tbody id="tabel_procedure">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Memuat data referensi tindakan...</td>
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
    <?php include 'ModalProcedure.php'; ?>
<?php endif; ?>
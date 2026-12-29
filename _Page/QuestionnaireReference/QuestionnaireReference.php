<?php
    if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Questionnaire Reference')):
        include "_Page\\Error\\NoAccess.php";
    else:
        $questionnaireReferenceCanCreate = GetStatusAccess($Conn, (int) $SessionIdAkses, 'Tambah Questionnaire Reference');
        $questionnaireReferenceCanExport = GetStatusAccess($Conn, (int) $SessionIdAkses, 'Export Questionnaire Reference');
        $questionnaireReferenceCanImport = GetStatusAccess($Conn, (int) $SessionIdAkses, 'Import Questionnaire Reference');
?>
    <section id="ViewQuestionnaireReference" data-feature-view="questionnaire-reference">
        <div class="page-header page-header-app">
            <div>
                <h1 class="page-title">
                    <a href="">Referensi Kuesioner</a>
                </h1>
                <nav class="page-breadcrumb" aria-label="Breadcrumb">
                    <span>Referensi</span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span class="current">Kuesioner</span>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($questionnaireReferenceCanExport || $questionnaireReferenceCanImport): ?>
                    <div class="dropdown">
                        <button type="button" class="btn toolbar-btn toolbar-btn-muted dropdown-toggle" id="btnExportImportQuestionnaireReference" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Export atau Import data">
                            <i class="bi bi-arrow-down-up me-1" aria-hidden="true"></i>Export/Import
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="btnExportImportQuestionnaireReference">
                            <?php if ($questionnaireReferenceCanExport): ?>
                                <li><button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#ModalExport"><i class="bi bi-download me-2" aria-hidden="true"></i>Export</button></li>
                            <?php endif; ?>
                            <?php if ($questionnaireReferenceCanImport): ?>
                                <li><button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#ModalImport"><i class="bi bi-upload me-2" aria-hidden="true"></i>Import</button></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>Filter
                </button>
                <?php if ($questionnaireReferenceCanCreate): ?>
                    <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah data">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card app-card">
            <div class="card-header app-card-header border-0">
                <h2 class="card-title app-card-title mb-0">Data Referensi Kuesioner</h2>
            </div>
            <div class="card-body app-card-body border-0">
                <div class="table-responsive app-table-wrap">
                    <table class="table table-hover table-sm align-middle mb-0 app-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center"><b>No</b></th>
                                <th scope="col"><b>Kode</b></th>
                                <th scope="col"><b>Judul</b></th>
                                <th scope="col"><b>Sumber</b></th>
                                <th scope="col"><b>Versi</b></th>
                                <th scope="col" class="text-center"><b>Pertanyaan</b></th>
                                <th scope="col"><b>Status</b></th>
                                <th scope="col" class="text-center"><b>Opsi</b></th>
                            </tr>
                        </thead>
                        <tbody id="tabel_questionnaire_reference">
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Memuat data referensi kuesioner...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer app-card-footer border-0">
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

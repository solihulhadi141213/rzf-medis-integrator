<?php
if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Questionnaire Response')):
    include "_Page/Error/NoAccess.php";
else:
    $canCreateQuestionnaireResponse = GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'Tambah Questionnaire Response');
    $canExportQuestionnaireResponse = GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'Export Questionnaire Response');
?>
    <section id="ViewQuestionnaireResponseResume" data-feature-view="questionnaire-response-resume">
        <div class="page-header page-header-app">
            <div>
                <h1 class="page-title">
                    <a href="">Questionnaire Response</a>
                </h1>
                <nav class="page-breadcrumb" aria-label="Breadcrumb">
                    <span>Rekam Medis</span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span class="current">Questionnaire Response</span>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($canExportQuestionnaireResponse): ?>
                    <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalDownload" title="Export data">
                        <i class="bi bi-filetype-xlsx me-1" aria-hidden="true"></i>Export
                    </button>
                <?php endif; ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
                </button>
                <?php if ($canCreateQuestionnaireResponse): ?>
                    <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah questionnaire response">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card app-card">
            <div class="card-header app-card-header border-0">
                <h2 class="card-title app-card-title mb-0">Data Questionnaire Response</h2>
            </div>
            <div class="card-body app-card-body">
                <div class="table-responsive app-table-wrap">
                    <table class="table table-hover table-sm align-middle mb-0 app-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center"><b>No</b></th>
                                <th scope="col"><b>No.RM</b></th>
                                <th scope="col"><b>Nama Pasien</b></th>
                                <th scope="col"><b>Tgl.Kunjungan</b></th>
                                <th scope="col"><b>Kuesioner</b></th>
                                <th scope="col"><b>Sumber Jawaban</b></th>
                                <th scope="col"><b>Practitioner</b></th>
                                <th scope="col"><b>ID Questionnaire Response</b></th>
                                <th scope="col"><b>Status</b></th>
                                <th scope="col" class="text-center"><b>Opsi</b></th>
                            </tr>
                        </thead>
                        <tbody id="tabel_questionnaire_response_resume">
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">Memuat data...</td>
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
                        <button type="button" class="btn btn-page-nav" id="previous_page" aria-label="Halaman sebelumnya" title="Halaman sebelumnya">
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-page-nav" id="next_page" aria-label="Halaman berikutnya" title="Halaman berikutnya">
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

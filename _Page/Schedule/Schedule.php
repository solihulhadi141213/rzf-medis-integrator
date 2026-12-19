<?php
    if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Schedule')):
        include "_Page\\Error\\NoAccess.php";
    else:
?>
    <section id="ViewSchedule" data-feature-view="schedule">
        <div class="page-header page-header-app">
            <div>
                <h1 class="page-title">
                    <a href="">Jadwal Dokter</a>
                </h1>
                <nav class="page-breadcrumb" aria-label="Breadcrumb">
                    <span>Referensi</span>
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    <span class="current">Jadwal Praktek</span>
                </nav>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                    <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
                </button>
                <?php if (GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'Create Schedule')): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary modal_tambah" title="Tambah data">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Jadwal
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card app-card schedule-card">
            <div class="card-header app-card-header" style="border: none;">
                <h2 class="card-title app-card-title mb-0">Jadwal Dokter</h2>
            </div>
            <div class="card-body app-card-body" style="border: none;">
                <div class="table-responsive app-table-wrap">
                    <table class="table table-hover table-sm align-middle mb-0 app-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center"><b>No</b></th>
                                <th scope="col"><b>Poliklinik</b></th>
                                <th scope="col"><b>Nama Dokter</b></th>
                                <th scope="col" class="text-center" title="Senin"><b>SN</b></th>
                                <th scope="col" class="text-center" title="Selasa"><b>SL</b></th>
                                <th scope="col" class="text-center" title="Rabu"><b>RB</b></th>
                                <th scope="col" class="text-center" title="Kamis"><b>KM</b></th>
                                <th scope="col" class="text-center" title="Jumat"><b>JM</b></th>
                                <th scope="col" class="text-center" title="Sabtu"><b>SB</b></th>
                                <th scope="col" class="text-center" title="Minggu"><b>MG</b></th>
                            </tr>
                        </thead>
                        <tbody id="tabel_schedule">
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">Memuat jadwal dokter...</td>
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

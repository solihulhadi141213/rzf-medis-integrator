<?php
/**
 * Kunjungan.php
 * Halaman utama Kunjungan dengan dua section yang diatur oleh Kunjungan.js:
 * - Data Kunjungan  : toolbar (ekspor, filter, tambah), tabel data, dan paging.
 * - Detail Kunjungan: tersembunyi secara default, ditampilkan dari tombol Selengkapnya pada modal detail.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('List Encounter')) {
    include __DIR__ . '/../Error/NoAccess.php';
    return;
}

$canCreateEncounter = encounterHasAccess('Create Encounter');
$canUpdateEncounter = encounterHasAccess('Update Encounter');
$canDeleteEncounter = encounterHasAccess('Delete Encounter');
?>
<!-- ---------- Section Data Kunjungan ---------- -->
<section id="ViewKunjungan" data-feature-view="encounter">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title"><a href="">Kunjungan</a></h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Dashboard</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Kunjungan</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalExport" title="Ekspor data kunjungan">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Ekspor
            </button>
            <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
                <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
            </button>
            <?php if ($canCreateEncounter): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah kunjungan">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kunjungan
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card app-card encounter-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Master Kunjungan</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center"><b>No</b></th>
                            <th scope="col"><b>No.RM</b></th>
                            <th scope="col"><b>Nama Pasien</b></th>
                            <th scope="col"><b>Tanggal</b></th>
                            <th scope="col"><b>Tujuan</b></th>
                            <th scope="col"><b>Poliklinik</b></th>
                            <th scope="col"><b>Kelas/Ruangan</b></th>
                            <th scope="col"><b>Asuransi</b></th>
                            <th scope="col"><b>Status</b></th>
                            <th scope="col" class="text-center"><b>Opsi</b></th>
                        </tr>
                    </thead>
                    <tbody id="tabel_kunjungan">
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Memuat data kunjungan...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6"><small id="kunjungan_page_info" class="text-muted">0 / 0</small></div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="kunjungan_previous_page" aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="kunjungan_next_page" aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ---------- Section Detail Kunjungan (default tersembunyi) ---------- -->
<section id="ViewDetailKunjungan" class="d-none" data-feature-view="encounter-detail" data-encounter-id="">
    <div class="page-header page-header-app">
        <div>
            <h1 class="page-title">Detail Kunjungan</h1>
            <nav class="page-breadcrumb" aria-label="Breadcrumb">
                <span>Dashboard</span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <a href="#" class="encounter-back">Kunjungan</a>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                <span class="current">Detail Kunjungan</span>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn toolbar-btn toolbar-btn-muted encounter-back" title="Kembali ke data kunjungan">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali
            </button>
            <?php if ($canUpdateEncounter): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted encounter-edit" id="DetailButtonEdit" data-id="" title="Edit kunjungan">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit
                </button>
            <?php endif; ?>
            <?php if ($canDeleteEncounter): ?>
                <button type="button" class="btn toolbar-btn toolbar-btn-muted text-danger encounter-delete" id="DetailButtonHapus" data-id="" title="Hapus kunjungan">
                    <i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <!-- Detail informasi kunjungan dan performer -->
        <div class="col-md-8">
            <div class="card app-card encounter-card h-100">
                <div class="card-header app-card-header">
                    <h2 class="card-title app-card-title mb-0">Informasi Kunjungan</h2>
                </div>
                <div class="card-body app-card-body" id="DetailKunjunganContent">
                    <div class="text-muted">Pilih data kunjungan untuk melihat detail.</div>
                </div>
            </div>
        </div>

        <!-- Atribut kunjungan (sementara statis) -->
        <div class="col-md-4">
            <div class="card app-card encounter-card mb-3">
                <div class="card-header app-card-header">
                    <h2 class="card-title app-card-title mb-0"><i class="bi bi-clipboard2-pulse me-1" aria-hidden="true"></i>Pemeriksaan</h2>
                </div>
                <div class="card-body app-card-body">
                    <div class="text-muted small">Belum ada data pemeriksaan.</div>
                </div>
            </div>
            <div class="card app-card encounter-card mb-3">
                <div class="card-header app-card-header">
                    <h2 class="card-title app-card-title mb-0"><i class="bi bi-bandaid me-1" aria-hidden="true"></i>Tindakan</h2>
                </div>
                <div class="card-body app-card-body">
                    <div class="text-muted small">Belum ada data tindakan.</div>
                </div>
            </div>
            <div class="card app-card encounter-card">
                <div class="card-header app-card-header">
                    <h2 class="card-title app-card-title mb-0"><i class="bi bi-capsule me-1" aria-hidden="true"></i>Obat</h2>
                </div>
                <div class="card-body app-card-body">
                    <div class="text-muted small">Belum ada data obat.</div>
                </div>
            </div>
        </div>
    </div>
</section>

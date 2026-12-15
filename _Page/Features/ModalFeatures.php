<?php
/**
 * ModalFeatures.php
 * Menyediakan modal filter, formulir, detail, dan konfirmasi hapus.
 */

require_once __DIR__ . '/Common.php';
$featuresCsrf = featureEscape(featureCsrfToken());
?>

<!-- Modal filter dengan setiap field disusun secara vertikal. -->
<div class="modal fade" id="ModalFilterFeatures" tabindex="-1" aria-labelledby="ModalFilterFeaturesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="FormFilterFeatures" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $featuresCsrf ?>">
                <input type="hidden" name="page" id="features_filter_page" value="1">

                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFilterFeaturesLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Kode Fitur</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body features-filter-fields">
                    <div class="mb-3">
                        <label class="form-label" for="features_keyword">Kata kunci</label>
                        <input type="search" class="form-control" id="features_keyword" name="keyword" maxlength="5000" placeholder="Nama, kategori, atau deskripsi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="features_keyword_by">Cari pada</label>
                        <select class="form-select" id="features_keyword_by" name="keyword_by">
                            <option value="all">Semua kolom</option>
                            <option value="feature_name">Kode fitur</option>
                            <option value="feature_category">Kategori</option>
                            <option value="feature_description">Deskripsi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="features_category">Kategori</label>
                        <select class="form-select" id="features_category" name="category">
                            <option value="">Semua kategori</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="features_limit">Data per halaman</label>
                        <select class="form-select" id="features_limit" name="limit">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="features_order_by">Urutkan berdasarkan</label>
                        <select class="form-select" id="features_order_by" name="order_by">
                            <option value="id_service_feature">ID</option>
                            <option value="feature_name">Kode fitur</option>
                            <option value="feature_category">Kategori</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="features_short_by">Arah urutan</label>
                        <select class="form-select" id="features_short_by" name="short_by">
                            <option value="ASC">A ke Z / kecil ke besar</option>
                            <option value="DESC" selected>Z ke A / besar ke kecil</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Terapkan</button>
                    <button type="button" class="btn features-reset-button btn-rounded" id="features_reset_filter"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal tambah menggunakan form yang dimuat sesuai izin Create Kode Fitur. -->
<div class="modal fade" id="ModalTambahFeatures" tabindex="-1" aria-labelledby="ModalTambahFeaturesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered features-form-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalTambahFeaturesLabel"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Kode Fitur</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormAddFeaturesContainer">
                <div class="text-center text-muted">Memuat form...</div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-simpan btn-rounded" id="features_add_button" form="FormAddFeatures"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal edit metadata menggunakan form vertikal dan permission Update Kode Fitur. -->
<div class="modal fade" id="ModalEditFeatures" tabindex="-1" aria-labelledby="ModalEditFeaturesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered features-form-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalEditFeaturesLabel"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Kode Fitur</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormEditFeaturesContainer">
                <div class="text-center text-muted">Memuat form...</div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-simpan btn-rounded" id="features_edit_button" form="FormEditFeatures" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan Perubahan</button>
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal detail hanya dapat dimuat dengan permission Detail Kode Fitur. -->
<div class="modal fade" id="ModalDetailFeatures" tabindex="-1" aria-labelledby="ModalDetailFeaturesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalDetailFeaturesLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Kode Fitur</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="features_detail_body">
                <div class="text-center text-muted">Memuat detail...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal hapus menampilkan detail, dampak referensi, dan konfirmasi pengguna. -->
<div class="modal fade" id="ModalHapusFeatures" tabindex="-1" aria-labelledby="ModalHapusFeaturesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="FormHapusFeatures">
                <input type="hidden" name="csrf_token" value="<?= $featuresCsrf ?>">
                <input type="hidden" name="id_service_feature" id="delete_feature_id">

                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalHapusFeaturesLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Kode Fitur</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="features_delete_detail"><div class="text-center text-muted">Memuat pratinjau...</div></div>
                    <p class="mt-3 mb-0">Apakah Anda Yakin Akan Menghapus Data Ini?</p>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="features_delete_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger btn-rounded" id="features_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

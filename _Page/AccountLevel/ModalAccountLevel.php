<?php
/**
 * ModalAccountLevel.php
 * Menyediakan filter, formulir, detail, dan konfirmasi Level Akses.
 */

require_once __DIR__ . '/Common.php';
$accountLevelCsrf = accountLevelEscape(accountLevelCsrfToken());
?>

<!-- Modal filter dengan setiap pilihan disusun vertikal. -->
<div class="modal fade" id="ModalFilterAccountLevel" tabindex="-1" aria-labelledby="ModalFilterAccountLevelLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="FormFilterAccountLevel" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $accountLevelCsrf ?>">
                <input type="hidden" name="page" id="account_level_filter_page" value="1">

                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFilterAccountLevelLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Level Akses</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body account-level-filter-fields">
                    <div class="mb-3">
                        <label class="form-label" for="account_level_keyword">Kata kunci</label>
                        <input type="search" class="form-control" id="account_level_keyword" name="keyword" maxlength="5000" placeholder="Nama level atau deskripsi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="account_level_keyword_by">Cari pada</label>
                        <select class="form-select" id="account_level_keyword_by" name="keyword_by">
                            <option value="all">Semua kolom</option>
                            <option value="level_name">Nama level</option>
                            <option value="level_description">Deskripsi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="account_level_limit">Data per halaman</label>
                        <select class="form-select" id="account_level_limit" name="limit">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="account_level_order_by">Urutkan berdasarkan</label>
                        <select class="form-select" id="account_level_order_by" name="order_by">
                            <option value="id_account_level">ID</option>
                            <option value="level_name">Nama level</option>
                            <option value="account_count">Jumlah akun</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="account_level_sort_by">Arah urutan</label>
                        <select class="form-select" id="account_level_sort_by" name="sort_by">
                            <option value="ASC">A ke Z / kecil ke besar</option>
                            <option value="DESC" selected>Z ke A / besar ke kecil</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Terapkan</button>
                    <button type="button" class="btn btn-batal btn-rounded" id="account_level_reset_filter"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal tambah hanya dapat memuat form untuk akun dengan izin Create Account Level. -->
<div class="modal fade" id="ModalTambahAccountLevel" tabindex="-1" aria-labelledby="ModalTambahAccountLevelLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered account-level-form-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalTambahAccountLevelLabel"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Level Akses</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormAddAccountLevelContainer">
                <div class="text-center text-muted">Memuat form...</div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-simpan btn-rounded" id="account_level_add_button" form="FormAddAccountLevel" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal edit hanya dapat memuat form untuk akun dengan izin Update Account Level. -->
<div class="modal fade" id="ModalEditAccountLevel" tabindex="-1" aria-labelledby="ModalEditAccountLevelLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered account-level-form-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalEditAccountLevelLabel"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Level Akses</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormEditAccountLevelContainer">
                <div class="text-center text-muted">Memuat form...</div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-simpan btn-rounded" id="account_level_edit_button" form="FormEditAccountLevel" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan Perubahan</button>
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal detail memuat informasi dan referensi fitur berdasarkan izin Detail Account Level. -->
<div class="modal fade" id="ModalDetailAccountLevel" tabindex="-1" aria-labelledby="ModalDetailAccountLevelLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalDetailAccountLevelLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Level Akses</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="account_level_detail_body">
                <div class="text-center text-muted">Memuat detail...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal hapus menampilkan detail serta dampak pada akun dan referensi akses. -->
<div class="modal fade" id="ModalHapusAccountLevel" tabindex="-1" aria-labelledby="ModalHapusAccountLevelLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <form id="FormHapusAccountLevel">
                <input type="hidden" name="csrf_token" value="<?= $accountLevelCsrf ?>">
                <input type="hidden" name="id_account_level" id="delete_account_level_id">

                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalHapusAccountLevelLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Level Akses</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="account_level_delete_detail"><div class="text-center text-muted">Memuat pratinjau...</div></div>
                    <div class="alert alert-warning mt-3 mb-0" role="alert">Data yang sudah Dihapus Tidak Bisa Dikembalikan Lagi. Apakah Anda Yakin Akan Menghapus Data Ini?</div>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="account_level_delete_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger btn-rounded account-level-modal-action" id="account_level_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded account-level-modal-action" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

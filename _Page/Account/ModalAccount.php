<?php
/**
 * ModalAccount.php
 * Menyediakan filter, formulir, detail, izin, dan konfirmasi akun.
 */

require_once __DIR__ . '/Common.php';
$accountCsrf = accountEscape(accountCsrfToken());
?>
<!-- Modal filter akun pengguna. -->
<div class="modal fade" id="ModalFilterAccount" tabindex="-1" aria-labelledby="ModalFilterAccountLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="FormFilterAccount" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $accountCsrf ?>">
                <input type="hidden" name="page" id="account_filter_page" value="1">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFilterAccountLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Akun</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body account-form-fields">
                    <div class="mb-3"><label class="form-label" for="account_keyword">Kata kunci</label><input type="search" class="form-control" id="account_keyword" name="keyword" maxlength="500" placeholder="Nama, email, atau nomor kontak"></div>
                    <div class="mb-3"><label class="form-label" for="account_keyword_by">Cari pada</label><select class="form-select" id="account_keyword_by" name="keyword_by"><option value="all">Semua kolom</option><option value="name">Nama</option><option value="email">Email</option><option value="phone">Nomor kontak</option></select></div>
                    <div class="mb-3"><label class="form-label" for="account_status_filter">Status</label><select class="form-select" id="account_status_filter" name="status"><option value="">Semua status</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
                    <div class="mb-3"><label class="form-label" for="account_level_filter">Level akses</label><select class="form-select" id="account_level_filter" name="id_account_level"><option value="">Semua level</option></select></div>
                    <div class="mb-3"><label class="form-label" for="account_limit">Data per halaman</label><select class="form-select" id="account_limit" name="limit"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></div>
                    <div class="mb-3"><label class="form-label" for="account_order_by">Urutkan berdasarkan</label><select class="form-select" id="account_order_by" name="order_by"><option value="accountId">ID</option><option value="name">Nama</option><option value="email">Email</option></select></div>
                    <div class="mb-0"><label class="form-label" for="account_sort_by">Arah urutan</label><select class="form-select" id="account_sort_by" name="sort_by"><option value="DESC" selected>Menurun</option><option value="ASC">Menaik</option></select></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Terapkan</button>
                    <button type="button" class="btn btn-batal btn-rounded" id="account_reset_filter"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal tambah akun. -->
<div class="modal fade" id="ModalTambahAccount" tabindex="-1" aria-labelledby="ModalTambahAccountLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered account-form-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalTambahAccountLabel"><i class="bi bi-person-plus" aria-hidden="true"></i> Tambah Akun</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="FormAddAccountContainer"><div class="text-center text-muted">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="account_add_button" form="FormAddAccount" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal edit akun. -->
<div class="modal fade" id="ModalEditAccount" tabindex="-1" aria-labelledby="ModalEditAccountLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered account-form-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalEditAccountLabel"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Akun</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="FormEditAccountContainer"><div class="text-center text-muted">Memuat formulir...</div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="account_edit_button" form="FormEditAccount" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan Perubahan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal ubah izin langsung akun. -->
<div class="modal fade" id="ModalPermissionAccount" tabindex="-1" aria-labelledby="ModalPermissionAccountLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered account-permission-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalPermissionAccountLabel"><i class="bi bi-shield-lock" aria-hidden="true"></i> Izin Akun</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="FormPermissionAccountContainer"><div class="text-center text-muted">Memuat izin...</div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="account_permission_button" form="FormPermissionAccount" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan Izin</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal detail akun menampilkan foto dan izin langsung serta izin level. -->
<div class="modal fade" id="ModalDetailAccount" tabindex="-1" aria-labelledby="ModalDetailAccountLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered account-detail-dialog"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalDetailAccountLabel"><i class="bi bi-person-vcard" aria-hidden="true"></i> Detail Akun</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="account_detail_body"><div class="text-center text-muted">Memuat detail...</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal hapus tidak menampilkan foto atau izin akun. -->
<div class="modal fade" id="ModalHapusAccount" tabindex="-1" aria-labelledby="ModalHapusAccountLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered"><div class="modal-content">
        <form id="FormHapusAccount">
            <input type="hidden" name="csrf_token" value="<?= $accountCsrf ?>"><input type="hidden" name="accountId" id="delete_account_id">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalHapusAccountLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Akun</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><div id="account_delete_detail"><div class="text-center text-muted">Memuat pratinjau...</div></div><div class="alert alert-warning mt-3 mb-0" role="alert">Data yang sudah Dihapus Tidak Bisa Dikembalikan Lagi. Apakah Anda Yakin Akan Menghapus Data Ini?</div><div class="alert alert-danger d-none mt-3 mb-0" id="account_delete_error" role="alert"></div></div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger btn-rounded account-modal-action" id="account_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button><button type="button" class="btn btn-batal btn-rounded account-modal-action" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button></div>
        </form>
    </div></div>
</div>

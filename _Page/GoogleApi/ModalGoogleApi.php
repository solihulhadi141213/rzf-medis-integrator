<?php
require_once __DIR__ . '/Common.php';
$csrf = htmlspecialchars(googleApiCsrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$googleCallbackUri = rtrim((string) getProjectEnvironmentValue('APP_URL', ''), '/') . '/_Page/GoogleApi/GoogleLoginCallback.php';
?>

<!-- Modal penyaringan daftar kredensial Google. -->
<div class="modal fade" id="ModalFilterGoogleApi" tabindex="-1" aria-labelledby="ModalFilterGoogleApiLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md"><div class="modal-content"><form id="FormFilterGoogleApi" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="page_filter" id="google_api_page_filter" value="1">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalFilterGoogleApiLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Google API</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><div class="mb-3"><label class="form-label" for="google_api_keyword">Kata kunci</label><input type="search" class="form-control" id="google_api_keyword" name="keyword" maxlength="255" placeholder="Environment atau Client ID"></div>
            <div class="mb-3"><label class="form-label" for="google_api_status_filter">Status</label><select class="form-select" id="google_api_status_filter" name="status"><option value="">Semua status</option><option value="1">Aktif</option><option value="0">Tidak aktif</option></select></div>
            <label class="form-label" for="google_api_limit">Data per halaman</label><select class="form-select" id="google_api_limit" name="limit"><option value="5">5</option><option selected value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select>
        </div><div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Tampilkan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </form></div></div>
</div>

<!-- Form kredensial dipakai untuk tambah dan edit. -->
<div class="modal fade" id="ModalFormGoogleApi" tabindex="-1" aria-labelledby="ModalFormGoogleApiLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable google-api-scroll-form"><div class="modal-content"><form id="FormGoogleApi" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="id_setting_google" id="google_api_id">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalFormGoogleApiLabel"><i class="bi bi-google" aria-hidden="true"></i> Tambah Google API</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="credential_env">Environment <span class="text-danger">*</span></label><input type="text" class="form-control" id="credential_env" name="credential_env" maxlength="255" placeholder="Development atau Production" required></div>
            <div class="col-12"><label class="form-label" for="google_client_id">Client ID <span class="text-danger">*</span></label><input type="text" class="form-control" id="google_client_id" name="client_id" maxlength="2048" autocomplete="off" required></div>
            <div class="col-12"><label class="form-label" for="google_client_secret">Client Secret <span class="text-danger">*</span></label><input type="password" class="form-control" id="google_client_secret" name="client_secret" maxlength="4096" autocomplete="new-password" required><div class="form-text" id="google_client_secret_help">Client Secret disimpan pada server dan tidak ditampilkan kembali.</div></div>
            <div class="col-12"><label class="form-label" for="google_api_status">Status <span class="text-danger">*</span></label><select class="form-select" id="google_api_status" name="status" required><option value="0">Tidak aktif</option><option value="1">Aktif</option></select><div class="form-text">Hanya satu konfigurasi dapat aktif. Saat konfigurasi ini diaktifkan, konfigurasi aktif lain dinonaktifkan.</div></div>
            <div class="col-12"><div class="alert alert-info mb-0">Tambahkan Redirect URI ini pada Google Cloud Console: <code><?= htmlspecialchars($googleCallbackUri, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></code></div></div>
            <div class="col-12"><div class="alert alert-danger d-none mb-0" id="google_api_form_error" role="alert"></div></div>
        </div></div>
        <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="google_api_save_button"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </form></div></div>
</div>

<!-- Modal rincian Google API tanpa memaparkan Client Secret. -->
<div class="modal fade" id="ModalDetailGoogleApi" tabindex="-1" aria-labelledby="ModalDetailGoogleApiLabel" aria-hidden="true" data-bs-backdrop="static"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="ModalDetailGoogleApiLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Google API</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body" id="google_api_detail_body"><div class="text-center text-muted">Memuat data...</div></div>
    <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
</div></div></div>

<!-- Modal konfirmasi hapus. -->
<div class="modal fade" id="ModalHapusGoogleApi" tabindex="-1" aria-labelledby="ModalHapusGoogleApiLabel" aria-hidden="true" data-bs-backdrop="static"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content"><form id="FormHapusGoogleApi">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="id_setting_google" id="delete_google_api_id">
    <div class="modal-header"><h2 class="modal-title fs-5" id="ModalHapusGoogleApiLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Google API</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body"><div class="border rounded p-3 bg-light" id="delete_google_api_detail"><div class="text-muted">Memuat data...</div></div><p class="mt-3 mb-0">Data yang sudah dihapus tidak dapat dikembalikan. Apakah Anda yakin akan menghapus data ini?</p><div class="alert alert-danger d-none mt-3 mb-0" id="google_api_delete_error" role="alert"></div></div>
    <div class="modal-footer"><button type="submit" class="btn btn-danger btn-rounded" id="google_api_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button></div>
</form></div></div></div>

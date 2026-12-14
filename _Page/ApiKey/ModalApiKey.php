<?php $apiKeyCsrf = htmlspecialchars((string) ($_SESSION['csrf_api_key'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>

<!-- Modal filter untuk daftar API Key. -->
<div class="modal fade" id="ModalFilterApiKey" tabindex="-1" aria-labelledby="ModalFilterApiKeyLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md"><div class="modal-content">
        <form id="FormFilterApiKey" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $apiKeyCsrf ?>">
            <input type="hidden" name="page_filter" id="api_key_page_filter" value="1">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalFilterApiKeyLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter API Key</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label" for="api_key_keyword">Kata kunci</label><input class="form-control" type="search" id="api_key_keyword" name="keyword" maxlength="255" placeholder="Nama, deskripsi, atau Client ID"></div>
                <div class="mb-3"><label class="form-label" for="api_key_filter_status">Status</label><select class="form-select" id="api_key_filter_status" name="status"><option value="">Semua status</option><option value="1">Aktif</option><option value="0">Tidak aktif</option></select></div>
                <div><label class="form-label" for="api_key_limit">Jumlah data per halaman</label><select class="form-select" id="api_key_limit" name="limit"><option value="5">5</option><option selected value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Tampilkan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </form>
    </div></div>
</div>

<!-- Modal tambah dan edit API Key. -->
<div class="modal fade" id="ModalFormApiKey" tabindex="-1" aria-labelledby="ModalFormApiKeyLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <form id="FormApiKey" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= $apiKeyCsrf ?>"><input type="hidden" name="id_api_key" id="form_id_api_key">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalFormApiKeyLabel"><i class="bi bi-key" aria-hidden="true"></i> Tambah API Key</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-12"><label class="form-label" for="api_name">Nama API <span class="text-danger">*</span></label><input type="text" class="form-control" id="api_name" name="api_name" maxlength="255" required></div>
                <div class="col-12"><label class="form-label" for="api_description">Deskripsi <span class="text-danger">*</span></label><textarea class="form-control" id="api_description" name="api_description" rows="3" required></textarea></div>
                <div class="col-md-6"><label class="form-label" for="client_id">Client ID <span class="text-danger">*</span></label><div class="input-group"><input type="text" class="form-control font-monospace" id="client_id" name="client_id" maxlength="255" required><button type="button" class="btn btn-outline-primary" id="generate_client_id" title="Generate Client ID"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Generate</button></div></div>
                <div class="col-md-6"><label class="form-label" for="client_key">Client Key <span class="text-danger">*</span></label><div class="input-group"><input type="text" class="form-control font-monospace" id="client_key" name="client_key" required><button type="button" class="btn btn-outline-primary" id="generate_client_key" title="Generate Client Key"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Generate</button></div><div class="form-text">Saat edit, kosongkan jika tidak ingin mengganti Client Key.</div></div>
                <div class="col-md-6"><label class="form-label" for="expired_duration">Durasi kedaluwarsa token (jam) <span class="text-danger">*</span></label><input type="number" class="form-control" id="expired_duration" name="expired_duration" min="1" step="1" required></div>
                <div class="col-md-6"><label class="form-label" for="api_key_status">Status <span class="text-danger">*</span></label><select class="form-select" id="api_key_status" name="status" required><option value="1" selected>Aktif</option><option value="0">Tidak aktif</option></select></div>
                <div class="col-12"><div class="alert alert-warning mb-0">Simpan Client Key di tempat aman. Client Key digunakan untuk autentikasi aplikasi eksternal.</div></div>
                <div class="col-12"><div id="api_key_form_error" class="alert alert-danger d-none mb-0" role="alert"></div></div>
            </div></div>
            <div class="modal-footer"><button type="submit" class="btn btn-simpan btn-rounded" id="api_key_save_button"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </form>
    </div></div>
</div>

<!-- Modal detail menampilkan kredensial asli sesuai kebijakan penyimpanan yang dipilih. -->
<div class="modal fade" id="ModalDetailApiKey" tabindex="-1" aria-labelledby="ModalDetailApiKeyLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="ModalDetailApiKeyLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail API Key</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="api_key_detail_body"><div class="text-center text-muted">Memuat detail API Key...</div></div>
        <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
    </div></div>
</div>

<!-- Modal konfirmasi hapus beserta detail data tanpa client key. -->
<div class="modal fade" id="ModalHapusApiKey" tabindex="-1" aria-labelledby="ModalHapusApiKeyLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <form id="FormHapusApiKey"><input type="hidden" name="csrf_token" value="<?= $apiKeyCsrf ?>"><input type="hidden" name="id_api_key" id="delete_id_api_key">
            <div class="modal-header"><h2 class="modal-title fs-5" id="ModalHapusApiKeyLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus API Key</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><div class="border rounded p-3 bg-light" id="delete_api_key_details"><div class="text-muted">Memuat detail API Key...</div></div><p class="mt-3 mb-0">Data yang sudah dihapus tidak bisa dikembalikan lagi. Apakah Anda yakin akan menghapus data ini?</p><div id="api_key_delete_error" class="alert alert-danger d-none mt-3 mb-0" role="alert"></div></div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger btn-rounded" id="api_key_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button></div>
        </form>
    </div></div>
</div>

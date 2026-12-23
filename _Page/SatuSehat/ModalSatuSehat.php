<?php $satuSehatCsrf = htmlspecialchars((string) ($_SESSION['csrf_satusehat'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>

<!-- Modal filter daftar kredensial SATUSEHAT. -->
<div class="modal fade" id="ModalFilterSatuSehat" tabindex="-1" aria-labelledby="ModalFilterSatuSehatLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form id="FormFilterSatuSehat" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $satuSehatCsrf ?>">
                <input type="hidden" name="page_filter" id="satusehat_page_filter" value="1">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFilterSatuSehatLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Kredensial</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="satusehat_keyword">Kata kunci</label>
                        <input type="search" class="form-control" id="satusehat_keyword" name="keyword" maxlength="255" placeholder="Nama, URL, atau Organization ID">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="satusehat_filter_status">Status</label>
                        <select class="form-select" id="satusehat_filter_status" name="status">
                            <option value="">Semua status</option>
                            <option value="1">Aktif</option>
                            <option value="0">Tidak aktif</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="satusehat_limit">Jumlah data per halaman</label>
                        <select class="form-select" id="satusehat_limit" name="limit">
                            <option value="5">5</option>
                            <option selected value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check" aria-hidden="true"></i> Tampilkan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal tambah dan edit kredensial SATUSEHAT. -->
<div class="modal fade" id="ModalFormSatuSehat" tabindex="-1" aria-labelledby="ModalFormSatuSehatLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="FormSatuSehat" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $satuSehatCsrf ?>">
                <input type="hidden" name="credentialId" id="satusehat_credential_id">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFormSatuSehatLabel"><i class="bi bi-shield-lock" aria-hidden="true"></i> Tambah Kredensial</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="credentialName">Nama Kredensial <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="credentialName" name="credentialName" maxlength="255" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="baseUrl"><i>Base URL</i> <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="baseUrl" name="baseUrl" maxlength="255" placeholder="https://alamat-api-resmi" required>
                            <small class="form-text text-muted">Gunakan alamat API <i>SATUSEHAT</i> dengan koneksi <i>HTTPS</i>.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="organizationId"><i>Organization ID</i> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="organizationId" name="organizationId" maxlength="255" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="clientKey"><i>Client ID</i> <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="clientKey" name="clientKey" maxlength="255" autocomplete="new-password" spellcheck="false" required>
                                <button type="button" class="btn btn-outline-secondary satusehat-toggle-input" data-target="#clientKey" aria-label="Tampilkan Client ID" title="Tampilkan"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div>
                            <small class="form-text text-muted" id="client_key_help">Diisi saat menambahkan kredensial baru.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="secretKey"><i>Client Secret</i> <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="secretKey" name="secretKey" maxlength="255" autocomplete="new-password" spellcheck="false" required>
                                <button type="button" class="btn btn-outline-secondary satusehat-toggle-input" data-target="#secretKey" aria-label="Tampilkan Client Secret" title="Tampilkan"><i class="bi bi-eye" aria-hidden="true"></i></button>
                            </div>
                            <small class="form-text text-muted" id="secret_key_help">Diisi saat menambahkan kredensial baru.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="satusehat_status">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="satusehat_status" name="status" required>
                                <option value="0" selected>Tidak aktif</option>
                                <option value="1">Aktif</option>
                            </select>
                            <small class="form-text text-muted">Mengaktifkan kredensial ini akan menonaktifkan kredensial aktif lainnya.</small>
                        </div>
                        <div class="col-12"><div class="alert alert-danger d-none mb-0" id="satusehat_form_error" role="alert"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="satusehat_save_button"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal detail kredensial tanpa nilai rahasia. -->
<div class="modal fade" id="ModalDetailSatuSehat" tabindex="-1" aria-labelledby="ModalDetailSatuSehatLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalDetailSatuSehatLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Kredensial</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="satusehat_detail_body"><div class="text-center text-muted">Memuat data...</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus kredensial dan ringkasan data. -->
<div class="modal fade" id="ModalHapusSatuSehat" tabindex="-1" aria-labelledby="ModalHapusSatuSehatLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="FormHapusSatuSehat">
                <input type="hidden" name="csrf_token" value="<?= $satuSehatCsrf ?>">
                <input type="hidden" name="credentialId" id="delete_satusehat_id">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalHapusSatuSehatLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Kredensial</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="border rounded p-3 bg-light" id="delete_satusehat_details"><div class="text-muted small">Memuat detail kredensial...</div></div>
                    <p class="mt-3 mb-0">Data yang sudah dihapus tidak bisa dikembalikan lagi. Apakah Anda yakin akan menghapus data ini?</p>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="satusehat_delete_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger btn-rounded" id="satusehat_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal hasil uji koneksi SATUSEHAT. -->
<div class="modal fade" id="ModalUjiSatuSehat" tabindex="-1" aria-labelledby="ModalUjiSatuSehatLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalUjiSatuSehatLabel"><i class="bi bi-plug" aria-hidden="true"></i> Uji Koneksi <i>SATUSEHAT</i></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="satusehat_test_result"><div class="text-center text-muted">Menyiapkan uji koneksi...</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/Common.php';

$csrf = emailGatewayCsrfField();
?>

<!-- Filter Data Email Gateway -->
<div class="modal fade" id="ModalFilterEmailGateway" tabindex="-1" aria-labelledby="ModalFilterEmailGatewayLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form id="ProsesFilterEmailGateway" autocomplete="off">
                <input type="hidden" name="email_page_filter" id="email_page_filter" value="1">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFilterEmailGatewayLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Data</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="email_keyword">Kata kunci</label>
                        <input type="search" class="form-control" id="email_keyword" name="email_keyword" maxlength="255" placeholder="Email, nama pengirim, atau URL provider">
                    </div>
                    <div class="mb-3">
                        <label for="email_status">Status</label>
                        <select class="form-select" id="email_status" name="email_status">
                            <option value="">Semua status</option>
                            <option value="1">Aktif</option>
                            <option value="0">Tidak aktif</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label for="email_limit">Jumlah data per halaman</label>
                        <select class="form-select" id="email_limit" name="email_limit">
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

<!-- Tambah Email Gateway -->
<div class="modal fade" id="ModalFormEmailGateway" tabindex="-1" aria-labelledby="ModalFormEmailGatewayLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered email-gateway-modal">
        <div class="modal-content">
            <form id="ProsesTambahEmailGateway" autocomplete="off" enctype="multipart/form-data">
                <?= $csrf ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFormEmailGatewayLabel"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Email Gateway</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <!-- Field: Email Gateway -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="email_gateway">Email Gateway <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email_gateway" name="email_gateway" maxlength="255" placeholder="nama@contoh.id" required>
                        </div>

                        <!-- Field: Password -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="password_gateway">Password Gateway <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_gateway" name="password_gateway" maxlength="255" required>
                            <small class="form-text text-muted">Password disimpan sebagai teks biasa pada tabel dan tidak ditampilkan ulang.</small>
                        </div>

                        <!-- Field: URL Provider -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="url_provider">URL Provider <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="url_provider" name="url_provider" maxlength="2048" placeholder="smtp.hostinger.com" required>
                        </div>

                        <!-- Field: Port -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="port_gateway"><i>Port</i> <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="port_gateway" name="port_gateway" min="1" max="65535" value="587" required>
                        </div>

                        <!-- Field: Nama Pengirim -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="nama_pengirim">Nama Pengirim <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_pengirim" name="nama_pengirim" maxlength="2555" placeholder="Nama unit atau instansi" required>
                        </div>

                        <!-- Field: URL Service -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="url_service">URL Service <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="url_service" name="url_service" maxlength="2048" placeholder="https://webmail-contoh.id" required>
                            <small class="form-text text-muted">Gunakan URL dasar tanpa trailing slash dan tanpa /index.php.</small>
                        </div>

                        <!-- Field: Status -->
                        <div class="col-12 col-sm-6 gw-6">
                            <label class="form-label" for="status">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="0">Tidak aktif</option>
                                <option value="1">Aktif</option>
                            </select>
                            <small class="form-text text-muted">Mengaktifkan satu data akan menonaktifkan data email gateway lainnya.</small>
                        </div>

                        <!-- Pesan error formulir -->
                        <div class="col-12">
                            <div class="alert alert-danger d-none mb-0" id="email_form_error" role="alert"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="email_save_button"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Email Gateway -->
<div class="modal fade" id="ModalEditEmailGateway" tabindex="-1" aria-labelledby="ModalEditEmailGatewayLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered email-gateway-modal">
        <div class="modal-content">
            <form id="ProsesEditEmailGateway" autocomplete="off">
                <?= $csrf ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalEditEmailGatewayLabel"><i class="bi bi-pencil-square" aria-hidden="true"></i> Edit Email Gateway</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEditEmailGateway">
                        <div class="text-center text-muted">Memuat data...</div>
                    </div>
                    <div class="alert alert-danger d-none mb-0 mt-3" id="email_edit_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="email_edit_button" disabled><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Email Gateway -->
<div class="modal fade" id="ModalDetailEmailGateway" tabindex="-1" aria-labelledby="ModalDetailEmailGatewayLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered email-gateway-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalDetailEmailGatewayLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail Email Gateway</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetailEmailGateway">
                <div class="text-center text-muted">Memuat data...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Hapus Email Gateway -->
<div class="modal fade" id="ModalHapusEmailGateway" tabindex="-1" aria-labelledby="ModalHapusEmailGatewayLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md modal-dialog-centered email-gateway-modal">
        <div class="modal-content">
            <form id="ProsesHapusEmailGateway" autocomplete="off">
                <?= $csrf ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalHapusEmailGatewayLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus Email Gateway</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusEmailGateway">
                        <div class="text-muted small">Memuat detail pengaturan...</div>
                    </div>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="email_delete_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger btn-rounded" id="email_delete_button" disabled><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Kirim Email Uji -->
<div class="modal fade" id="ModalKirimEmailGateway" tabindex="-1" aria-labelledby="ModalKirimEmailGatewayLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="ProsesKirimEmailGateway" autocomplete="off">
                <?= $csrf ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalKirimEmailGatewayLabel"><i class="bi bi-send" aria-hidden="true"></i> Kirim Email Uji</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormKirimEmailGateway">
                        <div class="text-muted small">Memuat formulir...</div>
                    </div>
                    <div id="email_send_result"></div>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="email_send_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="email_send_button" disabled><i class="bi bi-send" aria-hidden="true"></i> Kirim</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $settingGeneralCsrf = htmlspecialchars((string) ($_SESSION['csrf_setting_general'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>

<!-- Modal filter data pengaturan. -->
<div class="modal fade" id="ModalFilterSetting" tabindex="-1" aria-labelledby="ModalFilterSettingLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form id="FormFilterSetting" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $settingGeneralCsrf ?>">
                <input type="hidden" name="page_filter" id="setting_page_filter" value="1">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFilterSettingLabel"><i class="bi bi-funnel" aria-hidden="true"></i> Filter Data</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="setting_keyword">Kata kunci</label>
                        <input type="search" class="form-control" id="setting_keyword" name="keyword" maxlength="255" placeholder="Nama fasilitas, alamat, atau kontak">
                    </div>
                    <div class="mb-3">
                        <label for="setting_filter_environment"><i>Environment</i></label>
                        <select class="form-select" id="setting_filter_environment" name="setting_name">
                            <option value="">Semua environment</option>
                            <option value="Development">Development</option>
                            <option value="Staging">Staging</option>
                            <option value="Production">Production</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="setting_filter_status">Status</label>
                        <select class="form-select" id="setting_filter_status" name="status">
                            <option value="">Semua status</option>
                            <option value="1">Aktif</option>
                            <option value="0">Tidak aktif</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="setting_limit">Jumlah data per halaman</label>
                        <select class="form-select" id="setting_limit" name="limit">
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

<!-- Modal tambah dan edit pengaturan. -->
<div class="modal fade" id="ModalFormSetting" tabindex="-1" aria-labelledby="ModalFormSettingLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <form id="FormSettingGeneral" enctype="multipart/form-data" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $settingGeneralCsrf ?>">
                <input type="hidden" name="id_setting" id="setting_id">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalFormSettingLabel"><i class="bi bi-gear" aria-hidden="true"></i> Tambah <i>Setting</i></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="setting_name">Environment <span class="text-danger">*</span></label>
                            <select class="form-select" id="setting_name" name="setting_name" required>
                                <option value="">Pilih environment</option>
                                <option value="Development">Development</option>
                                <option value="Staging">Staging</option>
                                <option value="Production">Production</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="setting_status">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="setting_status" name="status" required>
                                <option value="0" selected>Tidak aktif</option>
                                <option value="1">Aktif</option>
                            </select>
                            <small class="form-text text-muted">Jika diaktifkan, pengaturan aktif lainnya akan dinonaktifkan.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="base_url"><i>Base URL</i> <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="base_url" name="base_url" maxlength="255" placeholder="https://contoh.id" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hospital_name">Nama fasilitas <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="hospital_name" name="hospital_name" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hospital_code">Kode fasilitas</label>
                            <input type="text" class="form-control" id="hospital_code" name="hospital_code" maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="hospital_address">Alamat fasilitas <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="hospital_address" name="hospital_address" rows="2" maxlength="255" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hospital_contact">Kontak fasilitas <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="hospital_contact" name="hospital_contact" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="hospital_email">Email fasilitas <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="hospital_email" name="hospital_email" maxlength="255" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="hospital_manager">Nama pimpinan fasilitas</label>
                            <input type="text" class="form-control" id="hospital_manager" name="hospital_manager" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="logo_square">Logo persegi (<i>Primary</i>, rasio 1:1)</label>
                            <input type="file" class="d-none setting-logo-input" id="logo_square" name="logo_square" accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.svg,image/jpeg,image/png,image/gif,image/bmp,image/webp,image/svg+xml">
                            <button type="button" class="dropzone-setting" id="dropzoneLogoSquare" data-input="logo_square" aria-describedby="logo_square_help">
                                <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                                <span id="dropzoneLogoSquareText">Seret logo ke sini atau klik untuk memilih</span>
                            </button>
                            <small class="form-text text-muted" id="logo_square_help">JPG, PNG, GIF, BMP, WEBP, atau SVG. Maksimal 2 MB.</small>
                            <div class="form-check mt-2 d-none" id="remove_square_wrap">
                                <input type="checkbox" class="form-check-input" id="remove_logo_square" name="remove_logo_square" value="1">
                                <label class="form-check-label" for="remove_logo_square">Hapus logo persegi saat disimpan</label>
                            </div>
                            <div class="setting-logo-preview-wrap d-none" id="preview_square_wrap"><img class="setting-logo-preview" id="preview_logo_square" alt="Pratinjau logo persegi"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="logo_horizontal">Logo horizontal (<i>Secondary</i>, rasio 16:9)</label>
                            <input type="file" class="d-none setting-logo-input" id="logo_horizontal" name="logo_horizontal" accept=".jpg,.jpeg,.png,.gif,.bmp,.webp,.svg,image/jpeg,image/png,image/gif,image/bmp,image/webp,image/svg+xml">
                            <button type="button" class="dropzone-setting" id="dropzoneLogoHorizontal" data-input="logo_horizontal" aria-describedby="logo_horizontal_help">
                                <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                                <span id="dropzoneLogoHorizontalText">Seret logo ke sini atau klik untuk memilih</span>
                            </button>
                            <small class="form-text text-muted" id="logo_horizontal_help">JPG, PNG, GIF, BMP, WEBP, atau SVG. Maksimal 2 MB.</small>
                            <div class="form-check mt-2 d-none" id="remove_horizontal_wrap">
                                <input type="checkbox" class="form-check-input" id="remove_logo_horizontal" name="remove_logo_horizontal" value="1">
                                <label class="form-check-label" for="remove_logo_horizontal">Hapus logo horizontal saat disimpan</label>
                            </div>
                            <div class="setting-logo-preview-wrap d-none" id="preview_horizontal_wrap"><img class="setting-logo-preview" id="preview_logo_horizontal" alt="Pratinjau logo horizontal"></div>
                        </div>
                        <div class="col-12"><div class="alert alert-danger d-none mb-0" id="setting_form_error" role="alert"></div></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="setting_save_button"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal detail pengaturan. -->
<div class="modal fade" id="ModalDetailSetting" tabindex="-1" aria-labelledby="ModalDetailSettingLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="ModalDetailSettingLabel"><i class="bi bi-info-circle" aria-hidden="true"></i> Detail <i>Setting</i></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="setting_detail_body"><div class="text-center text-muted">Memuat data...</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Tutup</button></div>
        </div>
    </div>
</div>

<!-- Modal konfirmasi hapus pengaturan. -->
<div class="modal fade" id="ModalHapusSetting" tabindex="-1" aria-labelledby="ModalHapusSettingLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form id="FormHapusSetting">
                <input type="hidden" name="csrf_token" value="<?= $settingGeneralCsrf ?>">
                <input type="hidden" name="id_setting" id="delete_setting_id">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="ModalHapusSettingLabel"><i class="bi bi-trash" aria-hidden="true"></i> Hapus <i>Setting</i></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="border rounded p-3 mt-3 bg-light">
                        <div id="delete_setting_details" aria-live="polite">
                            <div class="text-muted small">Memuat detail pengaturan...</div>
                        </div>
                    </div>
                    <p class="mt-3 mb-0">Data yang sudah Dihapus Tidak Bisa Dikembalikan Lagi.<br>Apakah Anda Yakin Akan Menghapus Data Ini?</p>
                    <div class="alert alert-danger d-none mt-3 mb-0" id="setting_delete_error" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-danger btn-rounded" id="setting_delete_button"><i class="bi bi-trash" aria-hidden="true"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle" aria-hidden="true"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

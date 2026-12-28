<?php
/**
 * ModalCarePlanReference.php
 * Modal fitur Referensi Rencana Perawatan: Filter, Export, Import, Tambah, Detail, Edit, dan Hapus.
 */

require_once __DIR__ . '/FormFields.php';

$carePlanReferenceCsrf = carePlanReferenceEscape(carePlanReferenceCsrfToken());
$carePlanReferenceCodeMax = carePlanReferenceCodeMaxLength();
?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Jumlah Baris</label>
                        <select name="batas" id="batas" class="form-select">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="OrderBy" class="form-label">Dasar Urutan</label>
                        <select name="OrderBy" id="OrderBy" class="form-select">
                            <option value="CarePlanReferenceId">Data Terbaru</option>
                            <option value="CarePlanCategoryName">Rencana Perawatan</option>
                            <option value="CarePlanCategoryDisplay">Display</option>
                            <option value="CarePlanCategoryCode">Code</option>
                            <option value="CarePlanCategorySystem">System</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A To Z</option>
                            <option value="DESC" selected>Z To A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua</option>
                            <option value="CarePlanCategoryName">Rencana Perawatan</option>
                            <option value="CarePlanCategoryDisplay">Display</option>
                            <option value="CarePlanCategoryCode">Code</option>
                            <option value="CarePlanCategorySystem">System</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label for="keyword" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan"><i class="bi bi-check"></i> Tampilkan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Export -->
<div class="modal fade" id="ModalExport" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Export Referensi Rencana Perawatan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <b>Jumlah Data</b><br>
                    <h3 class="mb-0" id="ExportTotalCarePlanReference">0</h3>
                </div>
                <div id="NotifikasiExport" class="mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-simpan" id="ButtonExport"><i class="bi bi-download"></i> Export Excel</button>
                <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Import -->
<div class="modal fade" id="ModalImport" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesImport" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $carePlanReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upload"></i> Import Referensi Rencana Perawatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small><b>Tata Cara Import</b></small>
                    <ol class="small mb-3">
                        <li>Unduh template Excel <a href="_Page/CarePlanReference/TemplateCarePlanReference.xlsx" target="_blank" class="text-primary text-decoration-underline">TemplateCarePlanReference.xlsx</a> (berisi 1 baris contoh).</li>
                        <li>Hapus baris contoh bila tidak diperlukan, lalu isi data mulai baris ke-2. Jangan mengubah judul kolom.</li>
                        <li>Semua kolom (<b>Rencana Perawatan</b>, <b>Display</b>, <b>Code</b>, <b>System</b>) wajib diisi. Code maksimal <?= $carePlanReferenceCodeMax ?> karakter (huruf, angka, titik, dan tanda hubung); System harus URL http/https, misalnya <code><?= carePlanReferenceEscape(carePlanReferenceDefaultSystem()) ?></code>.</li>
                        <li>Code dan Rencana Perawatan tidak boleh sama dengan data yang sudah ada maupun baris lain di file.</li>
                        <li>Simpan file, lalu seret ke kotak di bawah atau klik untuk memilih file.</li>
                    </ol>
                    <div class="alert alert-warning py-2 mb-3">
                        <small>Ukuran file maksimal <b>2 MB</b>. Jika data terlalu besar, bagi (split) menjadi beberapa file lalu import satu per satu.</small>
                    </div>
                    <input type="file" name="file_care_plan_reference" id="file_care_plan_reference" class="d-none" accept=".xlsx,.xls">
                    <div class="dropzone-patient" id="DropzoneCarePlanReference" role="button" tabindex="0" aria-label="Pilih file Excel">
                        <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                        <div class="dropzone-text" id="DropzoneTextCarePlanReference">Seret file Excel ke sini atau klik untuk memilih</div>
                    </div>
                    <div id="NotifikasiImport" class="patient-import-results mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonImport"><i class="bi bi-upload"></i> Import</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tambah -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $carePlanReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus-lg"></i> Tambah Referensi Rencana Perawatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php carePlanReferenceRenderFormFields('tambah'); ?>
                    <div id="NotifikasiTambah" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonTambah"><i class="bi bi-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Referensi Rencana Perawatan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="FormDetail"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-batal" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit -->
<div class="modal fade" id="ModalEdit" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $carePlanReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Referensi Rencana Perawatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"></div>
                    <div id="NotifikasiEdit" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonEdit"><i class="bi bi-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hapus -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $carePlanReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3"></i> Hapus Referensi Rencana Perawatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"></div>
                    <div id="NotifikasiHapus" class="mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan btn-danger" id="ButtonHapus" disabled><i class="bi bi-trash3"></i> Hapus</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

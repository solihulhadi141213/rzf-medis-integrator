<?php
/**
 * ModalImunisasiReference.php
 * Modal fitur Referensi Imunisasi: Filter, Export, Import, Tambah, Detail, Edit, Hapus (Soft/Hard), dan Pulihkan.
 */

require_once __DIR__ . '/FormFields.php';

$imunisasiReferenceCsrf = imunisasiReferenceEscape(imunisasiReferenceCsrfToken());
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
                            <option value="id_imunisasi_referensi">Data Terbaru</option>
                            <option value="nama_vaksin">Nama Vaksin</option>
                            <option value="kode_cvx">Kode Vaksin</option>
                            <option value="display_vaksin">Display Vaksin</option>
                            <option value="target_penyakit">Target Penyakit</option>
                            <option value="status">Status</option>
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
                            <option value="nama_vaksin">Nama Vaksin</option>
                            <option value="kode_cvx">Kode CVX</option>
                            <option value="kode_kemenkes">Kode Kemenkes (KFA)</option>
                            <option value="display_vaksin">Display</option>
                            <option value="target_penyakit">Target Penyakit</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword" class="form-control" maxlength="255">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="show_deleted" id="show_deleted" value="1">
                        <label class="form-check-label" for="show_deleted">Tampilkan data yang dihapus (Deleted)</label>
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
                <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Export Referensi Imunisasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <b>Jumlah Data</b><br>
                    <h3 class="mb-0" id="ExportTotalImunisasiReference">0</h3>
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
                <input type="hidden" name="csrf_token" value="<?= $imunisasiReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upload"></i> Import Referensi Imunisasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small><b>Tata Cara Import</b></small>
                    <ol class="small mb-3">
                        <li>Unduh template Excel <a href="_Page/ImunisasiReference/TemplateImunisasiReference.xlsx" target="_blank" class="text-primary text-decoration-underline">TemplateImunisasiReference.xlsx</a> (berisi 5 baris contoh).</li>
                        <li>Hapus baris contoh yang tidak diperlukan, lalu isi data mulai baris ke-2. Jangan mengubah judul kolom.</li>
                        <li>Hanya kolom <b>Nama Vaksin</b> yang wajib. Kode CVX hanya huruf, angka, titik, dan tanda hubung; Kode Kemenkes (KFA) hanya angka; System harus URL http/https.</li>
                        <li>Nama Vaksin, Kode CVX, dan Kode KFA tidak boleh sama dengan data yang sudah ada (termasuk data Deleted).</li>
                        <li>Simpan file, lalu seret ke kotak di bawah atau klik untuk memilih file.</li>
                    </ol>
                    <div class="alert alert-warning py-2 mb-3">
                        <small>Ukuran file maksimal <b>2 MB</b>. Jika data terlalu besar, bagi (split) menjadi beberapa file lalu import satu per satu.</small>
                    </div>
                    <input type="file" name="file_imunisasi_reference" id="file_imunisasi_reference" class="d-none" accept=".xlsx,.xls">
                    <div class="dropzone-patient" id="DropzoneImunisasiReference" role="button" tabindex="0" aria-label="Pilih file Excel">
                        <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                        <div class="dropzone-text" id="DropzoneTextImunisasiReference">Seret file Excel ke sini atau klik untuk memilih</div>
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
                <input type="hidden" name="csrf_token" value="<?= $imunisasiReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus-lg"></i> Tambah Referensi Imunisasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php imunisasiReferenceRenderFormFields('tambah'); ?>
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
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Referensi Imunisasi</h5>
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
                <input type="hidden" name="csrf_token" value="<?= $imunisasiReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Referensi Imunisasi</h5>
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

<!-- Hapus (Soft) -->
<div class="modal fade" id="ModalHapusSoft" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" class="imunisasi-reference-action-form" id="ProsesHapusSoft" data-url="ProsesHapusImunisasiReference.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $imunisasiReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3"></i> Hapus (Soft) Referensi Imunisasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="imunisasi-reference-action-body"></div>
                    <div class="imunisasi-reference-action-notice mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan btn-danger imunisasi-reference-action-button" disabled><i class="bi bi-trash3"></i> Hapus</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hapus (Hard) -->
<div class="modal fade" id="ModalHapusHard" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" class="imunisasi-reference-action-form" id="ProsesHapusHard" data-url="ProsesHapusImunisasiReference.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $imunisasiReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-x-octagon"></i> Hapus (Hard) Referensi Imunisasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="imunisasi-reference-action-body"></div>
                    <div class="imunisasi-reference-action-notice mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan btn-danger imunisasi-reference-action-button" disabled><i class="bi bi-x-octagon"></i> Hapus Permanen</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Pulihkan -->
<div class="modal fade" id="ModalPulihkan" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" class="imunisasi-reference-action-form" id="ProsesPulihkan" data-url="ProsesPulihkanImunisasiReference.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $imunisasiReferenceCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise"></i> Pulihkan Referensi Imunisasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="imunisasi-reference-action-body"></div>
                    <div class="imunisasi-reference-action-notice mt-3"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan imunisasi-reference-action-button" disabled><i class="bi bi-arrow-counterclockwise"></i> Pulihkan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

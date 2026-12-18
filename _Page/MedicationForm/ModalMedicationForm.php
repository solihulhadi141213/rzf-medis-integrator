<?php
/**
 * ModalMedicationForm.php
 * Kumpulan modal untuk fitur Referensi Medication Form.
 */

// Hitung total baris data untuk informasi modal export.
$totalMedicationFormRows = 0;
if (isset($Conn) && $Conn instanceof PDO) {
    try {
        $totalMedicationFormRows = (int) $Conn->query('SELECT COUNT(*) FROM medication_form_reference')->fetchColumn();
    } catch (Throwable $exception) {
        $totalMedicationFormRows = 0;
    }
}
?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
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
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
                            <option value="5">5</option>
                            <option selected value="10">10</option>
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
                            <option value="">Terbaru (ID)</option>
                            <option value="medicationFormCategory">Kategori</option>
                            <option value="medicationFormGroup">Group</option>
                            <option value="medicationFormName">Nama Sediaan</option>
                            <option value="medicationFormDisplay"><i>Display</i></option>
                            <option value="medicationFormCode"><i>Code</i></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A To Z</option>
                            <option selected value="DESC">Z To A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="medicationFormCategory">Kategori</option>
                            <option value="medicationFormGroup">Group</option>
                            <option value="medicationFormName">Nama Sediaan</option>
                            <option value="medicationFormDisplay"><i>Display</i></option>
                            <option value="medicationFormCode"><i>Code</i></option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <div id="FormFilter">
                            <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data sediaan...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded">
                        <i class="bi bi-check"></i> Tampilkan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Tambah Referensi Medication Form -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi <i>Medication Form</i></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="medicationFormCategory" class="form-label">
                            Kategori Sediaan <span class="text-danger">*</span>
                        </label>
                        <select name="medicationFormCategory" id="medicationFormCategory" class="form-select" required>
                            <option value="">Pilih atau ketik kategori...</option>
                        </select>
                        <small class="form-text text-muted">Menampilkan hingga 10 kategori yang tersedia atau ketik kategori baru.</small>
                    </div>
                    <div class="mb-3">
                        <label for="medicationFormGroup" class="form-label">
                            Group Sediaan <span class="text-danger">*</span>
                        </label>
                        <select name="medicationFormGroup" id="medicationFormGroup" class="form-select" required>
                            <option value="">Pilih Group</option>
                            <option value="Obat">Obat</option>
                            <option value="Alkes">Alkes</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="medicationFormName" class="form-label">
                            Nama Sediaan <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="medicationFormName" id="medicationFormName" class="form-control" maxlength="255" placeholder="Contoh: Tablet Salut Selaput" required>
                    </div>
                    <div class="mb-3">
                        <label for="medicationFormDisplay" class="form-label">
                            <i>Display</i> Sediaan <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="medicationFormDisplay" id="medicationFormDisplay" class="form-control" maxlength="255" placeholder="Contoh: Tablet Salut Selaput" required>
                    </div>
                    <div class="mb-3">
                        <label for="medicationFormCode" class="form-label">
                            <i>Code</i> Sediaan <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="medicationFormCode" id="medicationFormCode" class="form-control" maxlength="50" placeholder="Contoh: BS001" required>
                    </div>
                    <div class="mb-3">
                        <label for="medicationFormSystem" class="form-label">
                            Sistem Referensi (<i>System</i>) <span class="text-danger">*</span>
                        </label>
                        <input type="url" name="medicationFormSystem" id="medicationFormSystem" class="form-control" value="http://terminology.kemkes.go.id/CodeSystem/medication-form" placeholder="https://terminology.kemkes.go.id/CodeSystem/medication-form" required>
                        <small class="form-text text-muted">Harus berupa URL yang valid (contoh: http://terminology.kemkes.go.id/CodeSystem/medication-form).</small>
                    </div>
                    <div class="row">
                        <div class="col-12" id="NotifikasiTambah">
                            <!-- Notifikasi Tambah -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="ModalDetail" tabindex="-1" aria-labelledby="title_detail" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="title_detail">
                    <i class="bi bi-info-circle"></i> Detail Referensi <i>Medication Form</i>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12" id="FormDetail">
                        <!-- Form Detail Akan Muncul Disini -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="ModalEdit" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Referensi <i>Medication Form</i></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12" id="FormEdit">
                            <!-- Form Edit Akan Muncul Disini -->
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12" id="NotifikasiEdit">
                            <!-- Notifikasi Edit Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonEdit">
                        <i class="bi bi-floppy"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="ModalHapus" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Referensi <i>Medication Form</i></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12" id="FormHapus">
                            <!-- Form Hapus Akan Muncul Disini -->
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12" id="NotifikasiHapus">
                            <!-- Notifikasi Hapus Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonHapus">
                        <i class="bi bi-check"></i> Hapus Referensi
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Export -->
<div class="modal fade" id="ModalDownload" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="_Page/MedicationForm/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Data Referensi <i>Medication Form</i></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">
                        Total data yang akan diekspor: <b id="total_data_export"><?= number_format($totalMedicationFormRows, 0, ',', '.') ?> baris</b>
                    </p>
                    <div class="alert alert-warning text-center mb-0">
                        <small>
                            <b>PENTING</b><br>
                            Semakin banyak data referensi yang tersedia maka sistem akan membutuhkan waktu lebih lama untuk memproses permintaan anda.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan">
                        <i class="bi bi-download"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import -->
<div class="modal fade" id="ModalUpload" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesUpload" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Import Data Referensi <i>Medication Form</i></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <small><b>Petunjuk Penggunaan</b></small><br>
                            <ol class="mb-2">
                                <li>
                                    Download template file excel <a href="_Page/MedicationForm/TemplateMedicationForm.xlsx" target="_blank" class="text-primary text-decoration-underline">berikut ini.</a>
                                </li>
                                <li>Isi template sesuai kolom yang tersedia (Kategori, Group, Nama Sediaan, Display, Code, dan System).</li>
                                <li>Pastikan <i>Code</i> tidak duplikat dan kolom <i>System</i> berupa URL yang valid.</li>
                                <li>Simpan perubahan pada file tersebut, kemudian unggah pada form di bawah ini.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <input type="file" name="file_medication_form" id="file_medication_form" class="d-none" accept=".xlsx,.xls">
                            <div class="dropzone-alergen" id="dropzoneMedicationForm" role="button" tabindex="0">
                                <i class="bi bi-cloud-upload"></i>
                                <div class="dropzone-text" id="dropzoneTextMedicationForm">Seret file Excel ke sini atau klik untuk memilih</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12" id="NotifikasiUpload">
                            <!-- Notifikasi Import Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonUpload">
                        <i class="bi bi-upload"></i> Import Data
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

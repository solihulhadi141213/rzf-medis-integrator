<?php
/**
 * ModalDenominator.php
 * Kumpulan modal untuk fitur Referensi Denominator.
 */

// Hitung total baris data untuk informasi modal export.
$totalDenominatorRows = 0;
if (isset($Conn) && $Conn instanceof PDO) {
    try {
        $totalDenominatorRows = (int) $Conn->query('SELECT COUNT(*) FROM medication_denominator')->fetchColumn();
    } catch (Throwable $exception) {
        $totalDenominatorRows = 0;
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
                            <option value="medicationDenominatorName">Nama Denominator</option>
                            <option value="medicationDenominatorDisplay"><i>Display</i></option>
                            <option value="medicationDenominatorCode"><i>Code</i></option>
                            <option value="medicationDenominatorSystem"><i>System</i></option>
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
                            <option value="medicationDenominatorName">Nama Denominator</option>
                            <option value="medicationDenominatorDisplay"><i>Display</i></option>
                            <option value="medicationDenominatorCode"><i>Code</i></option>
                            <option value="medicationDenominatorSystem"><i>System</i></option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <div id="FormFilter">
                            <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data denominator...">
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

<!-- Tambah Referensi Denominator -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi Denominator</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="medicationDenominatorName" class="form-label">
                            Nama Denominator <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="medicationDenominatorName" id="medicationDenominatorName" class="form-control" maxlength="255" placeholder="Contoh: Milliliter" required>
                    </div>
                    <div class="mb-3">
                        <label for="medicationDenominatorDisplay" class="form-label">
                            <i>Display</i> <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="medicationDenominatorDisplay" id="medicationDenominatorDisplay" class="form-control" maxlength="255" placeholder="Contoh: Milliliter" required>
                    </div>
                    <div class="mb-3">
                        <label for="medicationDenominatorCode" class="form-label">
                            <i>Code</i> <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="medicationDenominatorCode" id="medicationDenominatorCode" class="form-control" maxlength="50" placeholder="Contoh: mL" required>
                    </div>
                    <div class="mb-3">
                        <label for="medicationDenominatorSystem" class="form-label">
                            <i>System</i> <span class="text-danger">*</span>
                        </label>
                        <input type="url" name="medicationDenominatorSystem" id="medicationDenominatorSystem" class="form-control" maxlength="255" value="http://unitsofmeasure.org" placeholder="http://unitsofmeasure.org" required>
                        <small class="form-text text-muted">Harus berupa URL yang valid (maksimal 255 karakter).</small>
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
                    <i class="bi bi-info-circle"></i> Detail Referensi Denominator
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
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Referensi Denominator</h5>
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
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Referensi Denominator</h5>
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
            <form action="_Page/Denominator/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Data Referensi Denominator</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <b>Jumlah Data</b><br>
                        <h3 class="fw-bold mb-0" id="total_data_export"><?= number_format($totalDenominatorRows, 0, ',', '.') ?></h3>
                    </div>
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
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Import Data Referensi Denominator</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <small><b>Petunjuk Penggunaan</b></small><br>
                            <ol class="mb-2">
                                <li>
                                    Download template file excel <a href="_Page/Denominator/TemplateDenominator.xlsx" target="_blank" class="text-primary text-decoration-underline">berikut ini.</a>
                                </li>
                                <li>Isi template sesuai kolom yang tersedia (Nama Denominator, Display, Code, dan Sistem Referensi).</li>
                                <li>Pastikan <i>Code</i> tidak duplikat dan kolom <i>System</i> berupa URL yang valid.</li>
                                <li>Simpan perubahan pada file tersebut, kemudian unggah pada form di bawah ini.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <input type="file" name="file_denominator" id="file_denominator" class="d-none" accept=".xlsx,.xls">
                            <div class="dropzone-alergen" id="dropzoneDenominator" role="button" tabindex="0">
                                <i class="bi bi-cloud-upload"></i>
                                <div class="dropzone-text" id="dropzoneTextDenominator">Seret file Excel ke sini atau klik untuk memilih</div>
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

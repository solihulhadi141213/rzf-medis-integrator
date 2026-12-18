<?php
/**
 * ModalSupplier.php
 * Kumpulan modal untuk fitur Master Supplier.
 */

require_once __DIR__ . '/Common.php';

// Hitung total baris data untuk informasi modal export.
$totalSupplierRows = 0;
if (isset($Conn) && $Conn instanceof PDO) {
    try {
        $countStatement = $Conn->prepare('SELECT COUNT(*) FROM supplier');
        $countStatement->execute();
        $totalSupplierRows = (int)$countStatement->fetchColumn();
    } catch (Throwable $exception) {
        $totalSupplierRows = 0;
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
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data Master Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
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
                            <option value="">Terbaru (ID)</option>
                            <option value="company_name">Nama Perusahaan</option>
                            <option value="company_email">Email Perusahaan</option>
                            <option value="pic_name">Nama PIC</option>
                            <option value="pic_contact">Kontak PIC</option>
                            <option value="bank_name">Nama Bank</option>
                            <option value="account_number">No Rekening</option>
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
                            <option value="company_name">Nama Perusahaan</option>
                            <option value="company_email">Email Perusahaan</option>
                            <option value="pic_name">Nama PIC</option>
                            <option value="pic_contact">Kontak PIC</option>
                            <option value="bank_name">Nama Bank</option>
                            <option value="account_number">No Rekening</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <div id="FormFilter">
                            <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data supplier...">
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

<!-- Tambah Master Supplier -->
<div class="modal fade" id="ModalTambah" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Master Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Segmen Informasi Perusahaan -->
                    <h6 class="fw-bold mb-3"><i class="bi bi-building me-1"></i> Informasi Perusahaan</h6>
                    <div class="mb-3">
                        <label for="company_name" class="form-label">Nama Perusahaan <span class="text-danger">*</span></label>
                        <input type="text" name="company_name" id="company_name" class="form-control" maxlength="255" placeholder="Contoh: PT Sumber Sehat" required>
                    </div>
                    <div class="mb-3">
                        <label for="company_contact" class="form-label">No Kontak Perusahaan <span class="text-danger">*</span></label>
                        <input type="text" name="company_contact" id="company_contact" class="form-control" maxlength="20" placeholder="Contoh: 02155512345" required>
                        <small class="form-text text-muted">Gunakan angka, tanda hubung, spasi, atau tanda tambah.</small>
                    </div>
                    <div class="mb-3">
                        <label for="company_email" class="form-label">Email Perusahaan (Opsional)</label>
                        <input type="email" name="company_email" id="company_email" class="form-control" maxlength="255" placeholder="Contoh: supplier@perusahaan.co.id">
                    </div>

                    <!-- Segmen Informasi PIC -->
                    <h6 class="fw-bold mb-3 mt-4"><i class="bi bi-person-badge me-1"></i> Informasi PIC</h6>
                    <div class="mb-3">
                        <label for="company_address" class="form-label">Alamat Operasional (Opsional)</label>
                        <textarea name="company_address" id="company_address" class="form-control" rows="2" maxlength="255" placeholder="Alamat lengkap operasional perusahaan"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="pic_name" class="form-label">Nama Lengkap PIC <span class="text-danger">*</span></label>
                        <input type="text" name="pic_name" id="pic_name" class="form-control" maxlength="255" placeholder="Nama lengkap penanggung jawab" required>
                    </div>
                    <div class="mb-3">
                        <label for="pic_contact" class="form-label">No Kontak PIC <span class="text-danger">*</span></label>
                        <input type="text" name="pic_contact" id="pic_contact" class="form-control" maxlength="20" placeholder="Contoh: 081234567890" required>
                        <small class="form-text text-muted">Gunakan angka, tanda hubung, spasi, atau tanda tambah.</small>
                    </div>

                    <!-- Segmen Rekening Bank -->
                    <h6 class="fw-bold mb-3 mt-4"><i class="bi bi-bank me-1"></i> Rekening Bank</h6>
                    <div class="mb-3">
                        <label for="bank_name" class="form-label">Nama Bank (Opsional)</label>
                        <select name="bank_name" id="bank_name" class="form-select">
                            <option value="">Pilih Bank</option>
                        </select>
                        <small class="form-text text-muted">Ketik untuk mencari atau menambahkan nama bank lain.</small>
                    </div>
                    <div class="mb-2">
                        <label for="account_number" class="form-label">No. Rekening (Opsional)</label>
                        <input type="text" name="account_number" id="account_number" class="form-control" maxlength="34" placeholder="Contoh: 1234567890">
                        <small class="form-text text-muted">Gunakan angka tanpa tanda baca selain spasi atau tanda hubung.</small>
                    </div>

                    <div class="row">
                        <div class="col-12" id="NotifikasiTambah">
                            <!-- Notifikasi Tambah Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Master Supplier -->
<div class="modal fade" id="ModalDetail" tabindex="-1" aria-labelledby="title_detail" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="title_detail">
                    <i class="bi bi-info-circle"></i> Detail Master Supplier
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
<!-- Edit Master Supplier -->
<div class="modal fade" id="ModalEdit" tabindex="-1" aria-labelledby="ModalEdit" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Master Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12" id="FormEdit">
                            <!-- Form Edit Akan Muncul Disini -->
                        </div>
                    </div>
                    <div class="row">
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

<!-- Hapus Master Supplier -->
<div class="modal fade" id="ModalHapus" tabindex="-1" aria-labelledby="ModalHapus" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Master Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12" id="FormHapus">
                            <!-- Form Hapus Akan Muncul Disini -->
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12" id="NotifikasiHapus">
                            <!-- Notifikasi Hapus Akan Muncul Disini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonHapus">
                        <i class="bi bi-check"></i> Hapus Supplier
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Export Data Master Supplier -->
<div class="modal fade" id="ModalExport" tabindex="-1" aria-labelledby="ModalExport" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="_Page/Supplier/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Data Master Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <strong>Jumlah Data</strong><br>
                        <h3 id="exportTotalData"><?= $totalSupplierRows ?></h3>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan">
                        <i class="bi bi-download"></i> Download Excel
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import Data Master Supplier -->
<div class="modal fade" id="ModalImport" tabindex="-1" aria-labelledby="ModalImport" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesUpload" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Import Data Master Supplier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <small><b>Petunjuk Penggunaan</b></small><br>
                            <ol class="mb-2">
                                <li>
                                    Download template file excel <a href="_Page/Supplier/TemplateSupplier.php" target="_blank" class="text-primary text-decoration-underline">berikut ini.</a>
                                </li>
                                <li>Isi template dengan data supplier yang akan diimport ke database</li>
                                <li>Simpan (Save) perubahan pada file tersebut, kemudian unggah pada form di bawah ini</li>
                            </ol>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <input type="file" name="file_supplier" id="file_supplier" class="d-none" accept=".xlsx,.xls">
                            <div class="dropzone-supplier" id="dropzoneSupplier" role="button" tabindex="0">
                                <i class="bi bi-cloud-upload"></i>
                                <div class="dropzone-text" id="dropzoneTextSupplier">Seret file Excel ke sini atau klik untuk memilih</div>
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
                        <i class="bi bi-upload"></i> Upload / Import
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
